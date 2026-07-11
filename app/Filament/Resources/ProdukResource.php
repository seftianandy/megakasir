<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukResource\Pages;
use App\Filament\Resources\ProdukResource\RelationManagers;
use App\Filament\Clusters\DataProduk;
use App\Models\Produk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Support\RawJs;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\HtmlString;
use Pelmered\FilamentMoneyField\Forms\Components\MoneyInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Filament\Support\Enums\Alignment;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProdukExport;
use App\Exports\ProdukExportWithReference;
use App\Imports\ProdukImport;
use Filament\Forms\Components\FileUpload;

class ProdukResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon = 'fluentui-box-24-o';

    protected static ?string $navigationLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?string $label = 'Produk';

    protected static ?string $slug = 'produk';

    protected static ?string $cluster = DataProduk::class;

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Data Produk')
                            ->schema([
                                Forms\Components\TextInput::make('nama_produk')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(
                                        table: 'produks',
                                        column: 'nama_produk',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn($rule) => $rule->whereNull('deleted_at'),
                                    )
                                    ->validationMessages([
                                        'unique' => 'Nama produk sudah terdaftar.',
                                    ])
                                    ->reactive()
                                    ->debounce(500)
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if (!empty($state)) {
                                            $set('kode_produk', ProdukResource::generateSkuFromName($state));
                                        }
                                    }),
                                Forms\Components\TextInput::make('kode_produk')
                                    ->label('Kode / SKU')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('barcode')
                                    ->maxLength(255)
                                    ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : null)
                                    ->unique(
                                        table: 'produks',
                                        column: 'barcode',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn($rule) => $rule->whereNull('deleted_at'),
                                    )
                                    ->validationMessages([
                                        'unique' => 'Barcode sudah terdaftar.',
                                    ])
                                    ->suffixAction(
                                        Forms\Components\Actions\Action::make('generate_barcode')
                                            ->icon('heroicon-o-sparkles')
                                            ->action(function (Set $set) {
                                                $barcode = self::generateUniqueBarcode();
                                                $set('barcode', $barcode);

                                                Notification::make()
                                                    ->title('Barcode berhasil di-generate!')
                                                    ->success()
                                                    ->send();
                                            })
                                    ),
                                Forms\Components\Select::make('kategori_produk_id')
                                    ->relationship('kategoriProduk', 'nama_kategori')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Select::make('satuan_produk_id')
                                    ->relationship('satuanProduk', 'nama_satuan')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\Select::make('supplier_id')
                                    ->relationship('supplier', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                Forms\Components\TextInput::make('stok_minimal')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('Jika produk memiliki harga eceran, gunakan stok minimal dalam satuan eceran.')
                                    ->maxLength(10),
                                Forms\Components\TextInput::make('stok')
                                    ->label('Stok')
                                    ->numeric()
                                    ->readOnly()
                                    ->helperText(new HtmlString('Catatan:<br/><li style="margin-left: 20px;">Stok tidak bisa diisi di halaman produk. <strong>Pengisian stok melalui mutasi stok</strong> dan stok pada produk akan otomatis terupdate.</li><li style="margin-left: 20px;">Stok untuk produk dengan kategori <strong>Jasa</strong> akan selalu 0.</li>'))
                                    ->default(0),
                                Forms\Components\TextInput::make('keterangan')
                                    ->maxLength(255),
                            ])
                    ]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Data Produk')
                            ->schema([
                                Forms\Components\TextInput::make('harga_beli')
                                    ->label('Harga Beli (modal)')
                                    ->prefix('Rp ')
                                    ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0)
                                    ->maxLength(15)
                                    ->helperText(new HtmlString('Catatan:<br/><li style="margin-left: 20px;">Untuk harga beli produk dengan kategori <strong>Jasa</strong> masukkan 0.</li>'))
                                    ->required(),
                                Forms\Components\TextInput::make('harga_jual')
                                    ->prefix('Rp ')
                                    ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0)
                                    ->maxLength(15)
                                    ->required(),
                                Forms\Components\FileUpload::make('gambar')
                                    ->image() // hanya izinkan gambar
                                    ->directory('produk') // disimpan di storage/app/public/produk
                                    ->disk('public') // menggunakan disk 'public'
                                    ->visibility('public') // agar bisa diakses publik
                                    ->preserveFilenames(),
                                Forms\Components\Toggle::make('is_active')
                                    ->default(true)
                                    ->required(),
                                Forms\Components\Toggle::make('allow_kode_diskon')
                                    ->label('Izinkan Kode Diskon')
                                    ->default(true)
                                    ->helperText('Apakah produk ini bisa menggunakan kode diskon voucher?')
                                    ->columnSpanFull(),

                                Forms\Components\Placeholder::make('info_diskon')
                                    ->label('Informasi Diskon Tambahan')
                                    ->content(fn($record) => new HtmlString(
                                        '<div class="text-sm space-y-1">' .
                                            '<p>• Diskon Kuantitas: ' . ($record?->has_diskon_kuantitas ? '<strong class="text-green-600">Aktif</strong>' : '<span class="text-gray-500">Tidak Aktif</span>') . '</p>' .
                                            '<p>• Harga Eceran: ' . ($record?->has_harga_eceran ? '<strong class="text-green-600">Aktif</strong>' : '<span class="text-gray-500">Tidak Aktif</span>') . '</p>' .
                                            '<p class="text-xs text-gray-500 mt-2">Atur diskon di tab "Diskon Kuantitas" dan "Harga Eceran" setelah menyimpan produk.</p>' .
                                            '</div>'
                                    ))
                                    ->hidden(fn($record) => $record === null)
                                    ->columnSpanFull(),
                            ])
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn($query) => $query->with([
                'hargaEceran.satuanPaket',
                'hargaEceran.satuanEceran',
                'satuanProduk',
                'kategoriProduk',
                'supplier'
            ]))
            ->columns([
                Tables\Columns\IconColumn::make('status_stok')
                    ->label('Status Stok')
                    ->alignment(Alignment::Center)
                    ->getStateUsing(fn(Produk $record): string => match (true) {
                        strtolower(optional($record->kategoriProduk)->nama_kategori) === 'jasa' || $record->stok > $record->stok_minimal
                        => 'aman',
                        $record->stok > 0 && $record->stok <= $record->stok_minimal
                        => 'minimal',
                        default => 'habis',
                    })
                    ->icon(fn(string $state): string => match ($state) {
                        'aman' => 'heroicon-s-check-circle',
                        'minimal' => 'heroicon-s-exclamation-triangle',
                        'habis' => 'heroicon-s-x-circle',
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'aman' => 'success',
                        'minimal' => 'warning',
                        'habis' => 'danger',
                    })
                    ->tooltip(fn(string $state): string => match ($state) {
                        'aman' => 'Aman',
                        'minimal' => 'Stok Menipis',
                        'habis' => 'Stok Habis',
                    }),
                Tables\Columns\ImageColumn::make('gambar')
                    ->disk('public')
                    ->label('Gambar')
                    ->circular()
                    ->defaultImageUrl(asset('images/default-product.png')),
                Tables\Columns\TextColumn::make('kode_produk')
                    ->label('Kode / SKU')
                    ->searchable(),
                Tables\Columns\TextColumn::make('barcode')
                    ->searchable(),
                Tables\Columns\TextColumn::make('nama_produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Beli (modal)')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_jual')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('satuanProduk.nama_satuan')
                    ->label('Satuan')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                // ========================================
                // KOLOM STOK YANG LEBIH DETAIL
                // ========================================
                Tables\Columns\TextColumn::make('stok')
                    ->label('Stok')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(function (Produk $record): string {
                        // Jika produk tidak memiliki harga eceran (penjualan eceran)
                        if (!$record->has_harga_eceran) {
                            $satuan = $record->satuanProduk->nama_satuan ?? 'unit';
                            return number_format($record->stok, 0, ',', '.') . ' ' . $satuan;
                        }

                        // Jika memiliki harga eceran, ambil data pertama (gunakan first())
                        $hargaEceran = $record->hargaEceran()->where('is_active', true)->first();

                        if (!$hargaEceran) {
                            return number_format($record->stok, 0, ',', '.');
                        }

                        $satuanPaket = $hargaEceran->satuanPaket->nama_satuan ?? 'Pack';
                        $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'Pcs';
                        $jumlahPerPaket = $hargaEceran->jumlah_per_paket ?? 1;

                        // Stok di database sudah dalam satuan terkecil
                        $stokTerkecil = $record->stok;

                        // Hitung jumlah paket dan sisa eceran
                        $jumlahPaket = floor($stokTerkecil / $jumlahPerPaket);
                        $sisaEceran = $stokTerkecil % $jumlahPerPaket;

                        // Format tampilan
                        if ($jumlahPaket > 0 && $sisaEceran > 0) {
                            return "{$jumlahPaket} {$satuanPaket} + {$sisaEceran} {$satuanEceran}";
                        } elseif ($jumlahPaket > 0) {
                            return "{$jumlahPaket} {$satuanPaket}";
                        } else {
                            return "{$sisaEceran} {$satuanEceran}";
                        }
                    })
                    ->description(function (Produk $record): ?string {
                        // Tampilkan total dalam satuan terkecil sebagai deskripsi
                        if ($record->has_harga_eceran && $record->stok > 0) {
                            $hargaEceran = $record->hargaEceran()->where('is_active', true)->first();
                            if ($hargaEceran) {
                                $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'pcs';
                                return "Total: " . number_format($record->stok, 0, ',', '.') . " {$satuanEceran}";
                            }
                        }
                        return null;
                    })
                    ->tooltip(function (Produk $record): ?string {
                        if ($record->has_harga_eceran) {
                            $hargaEceran = $record->hargaEceran()->where('is_active', true)->first();
                            if ($hargaEceran) {
                                $satuanPaket = $hargaEceran->satuanPaket->nama_satuan ?? 'Pack';
                                $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'Pcs';
                                $jumlahPerPaket = $hargaEceran->jumlah_per_paket ?? 1;
                                return "Konversi: 1 {$satuanPaket} = {$jumlahPerPaket} {$satuanEceran}";
                            }
                        }
                        return null;
                    }),

                Tables\Columns\TextColumn::make('stok_minimal')
                    ->label('Stok Minimal')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(function (Produk $record): string {
                        // Format stok minimal dengan satuan yang sesuai
                        if (!$record->has_harga_eceran) {
                            $satuan = $record->satuanProduk->nama_satuan ?? 'unit';
                            return number_format($record->stok_minimal, 0, ',', '.') . ' ' . $satuan;
                        }

                        $hargaEceran = $record->hargaEceran()->where('is_active', true)->first();
                        if ($hargaEceran) {
                            $satuanEceran = $hargaEceran->satuanEceran->nama_satuan ?? 'pcs';
                            return number_format($record->stok_minimal, 0, ',', '.') . ' ' . $satuanEceran;
                        }

                        return number_format($record->stok_minimal, 0, ',', '.');
                    }),

                Tables\Columns\TextColumn::make('kategoriProduk.nama_kategori')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('allow_kode_diskon')
                    ->boolean()
                    ->label('Kode Diskon')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('has_diskon_kuantitas')
                    ->boolean()
                    ->label('Diskon Qty')
                    ->tooltip(fn($record) => $record->has_diskon_kuantitas ? 'Produk memiliki diskon kuantitas' : 'Tidak ada diskon kuantitas')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('has_harga_eceran')
                    ->boolean()
                    ->label('Harga Eceran')
                    ->tooltip(fn($record) => $record->has_harga_eceran ? 'Produk memiliki harga eceran' : 'Tidak ada harga eceran')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('supplier')
                    ->label('Supplier')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->placeholder('Pilih Supplier'),
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('status_stok')
                    ->label('Status Stok')
                    ->options([
                        'habis' => 'Stok Habis',
                        'minimal' => 'Stok Minimal',
                        'aman' => 'Stok Aman',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value']) {
                            'habis' => $query->where('stok', 0),
                            'minimal' => $query->whereColumn('stok', '<=', 'stok_minimal')->where('stok', '>', 0),
                            'aman' => $query->whereColumn('stok', '>', 'stok_minimal'),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->headerActions([
                // Export Sederhana
                Tables\Actions\Action::make('export')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function () {
                        $fileName = 'produk_' . now()->format('Y-m-d_His') . '.xlsx';

                        Notification::make()
                            ->title('Export Berhasil')
                            ->success()
                            ->body('Data produk berhasil di-export.')
                            ->send();

                        return Excel::download(new ProdukExport(), $fileName);
                    }),

                // Export dengan Referensi (Recommended)
                Tables\Actions\Action::make('export_with_reference')
                    ->label('Export Excel (dengan Referensi)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->tooltip('Export data produk dengan sheet referensi kategori, satuan, dan supplier')
                    ->action(function () {
                        $fileName = 'produk_lengkap_' . now()->format('Y-m-d_His') . '.xlsx';

                        Notification::make()
                            ->title('Export Berhasil')
                            ->success()
                            ->body('Data produk lengkap dengan referensi berhasil di-export.')
                            ->send();

                        return Excel::download(new ProdukExportWithReference(), $fileName);
                    }),

                // Import Excel
                Tables\Actions\Action::make('import')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('gray')
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('File Excel')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel'
                            ])
                            ->required()
                            ->disk('local') // Gunakan disk local untuk temporary storage
                            ->directory('temp-imports')
                            ->maxSize(5120) // Max 5MB
                            ->helperText(new HtmlString('
                                <div class="text-sm space-y-2">
                                    <p class="font-semibold text-gray-700">📋 Format Import:</p>
                                    <ul class="list-disc list-inside space-y-1 text-gray-600">
                                        <li>Download template dari tombol "Download Template"</li>
                                        <li><strong>Wajib:</strong> Nama Produk, ID Kategori, ID Satuan, ID Supplier</li>
                                        <li><strong>Opsional:</strong> Kode/SKU, Barcode, Harga Beli/Jual</li>
                                        <li>Isi kolom <strong>ID Produk</strong> untuk update, kosongkan untuk data baru</li>
                                        <li>Stok tidak di-import (gunakan mutasi stok)</li>
                                        <li>Lihat sheet "Referensi" untuk ID yang valid</li>
                                    </ul>
                                </div>
                            ')),
                    ])
                    ->action(function (array $data) {
                        try {
                            // ======================================================
                            // ❌ SALAH (DIHAPUS)
                            // $filePath = storage_path('app/' . $data['file']);
                            // ======================================================

                            // ======================================================
                            // ✅ FIX: cek file via Storage (FILAMENT 3 WAY)
                            // ======================================================
                            if (!isset($data['file']) || !Storage::disk('local')->exists($data['file'])) {
                                throw new \Exception('File tidak ditemukan. Silakan upload ulang.');
                            }

                            // Create import instance
                            $import = new ProdukImport();

                            // ======================================================
                            // ❌ SALAH (DIHAPUS)
                            // Excel::import($import, $filePath);
                            // ======================================================

                            // ======================================================
                            // ✅ FIX: import pakai disk + relative path
                            // ======================================================
                            Excel::import(
                                $import,
                                $data['file'], // relative path
                                'local'        // disk
                            );

                            // Get statistics
                            $stats = [
                                'success' => $import->successCount ?? 0,
                                'updated' => $import->updatedCount ?? 0,
                                'failed' => count($import->failures() ?? []),
                            ];
                            $failures = $import->failures() ?? collect();

                            // Delete temporary file
                            try {
                                Storage::disk('local')->delete($data['file']);
                            } catch (\Exception $e) {
                                // Ignore deletion errors
                            }

                            // Build notification based on results
                            $totalProcessed = $stats['success'] + $stats['updated'] + $stats['failed'];

                            if ($stats['failed'] === 0) {
                                // ✅ Semua berhasil
                                Notification::make()
                                    ->title('🎉 Import Berhasil!')
                                    ->success()
                                    ->body(new HtmlString(
                                        "<div class='space-y-1'>
                                            <p><strong>Total: {$totalProcessed} baris diproses</strong></p>
                                            <p>✅ {$stats['success']} produk baru ditambahkan</p>
                                            <p>🔄 {$stats['updated']} produk diupdate</p>
                                        </div>"
                                    ))
                                    ->duration(5000)
                                    ->send();
                            } elseif ($stats['success'] > 0 || $stats['updated'] > 0) {
                                // ⚠️ Sebagian berhasil
                                $errorMessages = [];
                                $displayLimit = 5;
                                $failuresArray = $failures;

                                foreach ($failuresArray->slice(0, $displayLimit) as $failure) {
                                    $row = $failure->row();
                                    $errors = implode(', ', $failure->errors());
                                    $errorMessages[] = "<li><strong>Baris {$row}:</strong> {$errors}</li>";
                                }

                                $moreErrors = $failuresArray->count() > $displayLimit
                                    ? "<li class='text-orange-600'>... dan " . ($failuresArray->count() - $displayLimit) . " error lainnya</li>"
                                    : "";

                                Notification::make()
                                    ->title('⚠️ Import Selesai dengan Error')
                                    ->warning()
                                    ->body(new HtmlString(
                                        "<div class='space-y-2'>
                                            <div>
                                                <p><strong>Total: {$totalProcessed} baris diproses</strong></p>
                                                <p>✅ {$stats['success']} produk baru ditambahkan</p>
                                                <p>🔄 {$stats['updated']} produk diupdate</p>
                                                <p class='text-orange-600'>❌ {$stats['failed']} produk gagal</p>
                                            </div>
                                            <div class='mt-3'>
                                                <p class='font-semibold text-red-600'>Error Detail:</p>
                                                <ul class='list-disc list-inside text-sm space-y-1'>
                                                    " . implode('', $errorMessages) . "
                                                    {$moreErrors}
                                                </ul>
                                            </div>
                                            <p class='text-xs text-gray-600 mt-2'>💡 Tip: Perbaiki baris yang error dan import ulang</p>
                                        </div>"
                                    ))
                                    ->persistent()
                                    ->send();
                            } else {
                                // ❌ Semua gagal
                                $errorMessages = [];
                                $displayLimit = 10;
                                $failuresArray = $failures;

                                foreach ($failuresArray->slice(0, $displayLimit) as $failure) {
                                    $row = $failure->row();
                                    $errors = implode(', ', $failure->errors());
                                    $errorMessages[] = "<li><strong>Baris {$row}:</strong> {$errors}</li>";
                                }

                                $moreErrors = $failuresArray->count() > $displayLimit
                                    ? "<li class='text-red-600'>... dan " . ($failuresArray->count() - $displayLimit) . " error lainnya</li>"
                                    : "";

                                Notification::make()
                                    ->title('❌ Import Gagal')
                                    ->danger()
                                    ->body(new HtmlString(
                                        "<div class='space-y-2'>
                                            <p class='font-semibold'>Semua data gagal di-import ({$stats['failed']} baris)</p>
                                            <div class='mt-3'>
                                                <p class='font-semibold text-red-600'>Error Detail:</p>
                                                <ul class='list-disc list-inside text-sm space-y-1'>
                                                    " . implode('', $errorMessages) . "
                                                    {$moreErrors}
                                                </ul>
                                            </div>
                                            <div class='mt-3 p-2 bg-blue-50 rounded'>
                                                <p class='text-sm'><strong>💡 Kemungkinan Penyebab:</strong></p>
                                                <ul class='list-disc list-inside text-xs space-y-1 mt-1'>
                                                    <li>ID Kategori/Satuan/Supplier tidak ada di database</li>
                                                    <li>Format kolom tidak sesuai template</li>
                                                    <li>Nama produk kosong atau duplikat</li>
                                                </ul>
                                                <p class='text-xs mt-2'>📥 Download template baru dan pastikan format sudah benar</p>
                                            </div>
                                        </div>"
                                    ))
                                    ->persistent()
                                    ->send();
                            }
                        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                            // Validation exception dari Laravel Excel
                            $failures = $e->failures();
                            $errorMessages = [];
                            $displayLimit = 8;
                            $failuresArray = $failures instanceof \Illuminate\Support\Collection ? $failures->toArray() : $failures;

                            foreach (array_slice($failuresArray, 0, $displayLimit) as $failure) {
                                $row = $failure->row();
                                $errors = implode(', ', $failure->errors());
                                $errorMessages[] = "<li><strong>Baris {$row}:</strong> {$errors}</li>";
                            }

                            $moreErrors = count($failuresArray) > $displayLimit
                                ? "<li>... dan " . (count($failuresArray) - $displayLimit) . " error lainnya</li>"
                                : "";

                            // Delete temp file
                            try {
                                Storage::disk('local')->delete($data['file']);
                            } catch (\Exception $e) {
                            }

                            Notification::make()
                                ->title('❌ Validasi Import Gagal')
                                ->danger()
                                ->body(new HtmlString(
                                    "<div class='space-y-2'>
                                        <p>Data tidak sesuai dengan aturan validasi:</p>
                                        <ul class='list-disc list-inside text-sm space-y-1'>
                                            " . implode('', $errorMessages) . "
                                            {$moreErrors}
                                        </ul>
                                        <p class='text-xs text-gray-600 mt-2'>💡 Perbaiki data di Excel dan coba lagi</p>
                                    </div>"
                                ))
                                ->persistent()
                                ->send();
                        } catch (\Exception $e) {
                            // General exception

                            // Delete temp file
                            try {
                                if (isset($data['file'])) {
                                    Storage::disk('local')->delete($data['file']);
                                }
                            } catch (\Exception $deleteError) {
                            }

                            // Determine error type
                            $errorMessage = $e->getMessage();
                            $helpText = '';

                            if (str_contains($errorMessage, 'file') || str_contains($errorMessage, 'File')) {
                                $helpText = '📁 Pastikan file Excel yang diupload valid dan tidak corrupt.';
                            } elseif (str_contains($errorMessage, 'sheet') || str_contains($errorMessage, 'Sheet')) {
                                $helpText = '📊 Pastikan file Excel memiliki sheet dengan nama yang benar.';
                            } elseif (str_contains($errorMessage, 'memory') || str_contains($errorMessage, 'timeout')) {
                                $helpText = '💾 File terlalu besar. Coba pecah menjadi beberapa file lebih kecil.';
                            } else {
                                $helpText = '💡 Pastikan format file sesuai template dan coba lagi.';
                            }

                            Notification::make()
                                ->title('❌ Import Gagal')
                                ->danger()
                                ->body(new HtmlString(
                                    "<div class='space-y-2'>
                                        <p><strong>Terjadi kesalahan:</strong></p>
                                        <p class='text-sm bg-red-50 p-2 rounded'>{$errorMessage}</p>
                                        <p class='text-xs text-gray-600'>{$helpText}</p>
                                        <div class='mt-2 text-xs'>
                                            <p><strong>Langkah troubleshooting:</strong></p>
                                            <ol class='list-decimal list-inside space-y-1'>
                                                <li>Download template baru</li>
                                                <li>Copy data Anda ke template</li>
                                                <li>Pastikan format sudah sesuai</li>
                                                <li>Coba import lagi</li>
                                            </ol>
                                        </div>
                                    </div>"
                                ))
                                ->persistent()
                                ->send();
                        }
                    })
                    ->modalHeading('Import Data Produk')
                    ->modalDescription(new HtmlString('
                        <div class="space-y-2">
                            <p>Upload file Excel untuk menambah atau mengupdate data produk.</p>
                            <div class="bg-blue-50 p-3 rounded-lg mt-3">
                                <p class="font-semibold text-blue-900">📌 Penting:</p>
                                <ul class="list-disc list-inside text-sm text-blue-800 space-y-1 mt-1">
                                    <li>Produk <strong>baru</strong>: kosongkan kolom ID Produk</li>
                                    <li>Produk <strong>update</strong>: isi kolom ID Produk dengan ID yang ada</li>
                                    <li>Gunakan sheet "Referensi" untuk mendapatkan ID yang valid</li>
                                    <li>Hapus sheet "Referensi" pada file Excel yang diupload</li>
                                </ul>
                            </div>
                        </div>
                    '))
                    ->modalSubmitActionLabel('Import Sekarang')
                    ->modalWidth('lg')
                    ->closeModalByClickingAway(false),

                // Download Template
                Tables\Actions\Action::make('download_template')
                    ->label('Download Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->tooltip('Download template kosong untuk import')
                    ->action(function () {
                        // Export template dengan data kosong dari referensi saja
                        $fileName = 'template_import_produk_' . now()->format('Y-m-d') . '.xlsx';

                        Notification::make()
                            ->title('Download Template')
                            ->success()
                            ->body('Template import produk siap digunakan.')
                            ->send();

                        return Excel::download(new ProdukExportWithReference(), $fileName);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('generate_sku')
                        ->label('Generate SKU')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->requiresConfirmation()
                        ->modalHeading('Generate SKU')
                        ->modalDescription('Apakah Anda yakin ingin generate SKU untuk produk yang dipilih? Hanya produk yang belum memiliki SKU yang akan di-generate.')
                        ->modalSubmitActionLabel('Ya, Generate')
                        ->action(function (Collection $records) {
                            // Filter produk yang sudah punya SKU
                            $hasSku = $records->filter(fn($record) => !empty($record->kode_produk));

                            // Jika semua produk sudah punya SKU atau hanya 1 produk yang sudah punya SKU
                            if ($hasSku->count() === $records->count() || ($records->count() === 1 && $hasSku->count() === 1)) {
                                Notification::make()
                                    ->title('Gagal Generate SKU!')
                                    ->body('Semua produk yang dipilih sudah memiliki kode SKU. Proses dibatalkan.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // Generate SKU untuk produk yang belum punya
                            $count = 0;
                            foreach ($records as $record) {
                                if (empty($record->kode_produk) && !empty($record->nama_produk)) {
                                    $record->update([
                                        'kode_produk' => self::generateSkuFromName($record->nama_produk),
                                    ]);
                                    $count++;
                                }
                            }

                            Notification::make()
                                ->title('Berhasil Generate SKU!')
                                ->body("$count produk berhasil di-generate kode SKU-nya.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('generate_barcode')
                        ->label('Generate Barcode')
                        ->icon('heroicon-o-qr-code')
                        ->requiresConfirmation()
                        ->modalHeading('Generate Barcode')
                        ->modalDescription('Apakah Anda yakin ingin generate barcode untuk produk yang dipilih? Hanya produk yang belum memiliki barcode yang akan di-generate.')
                        ->modalSubmitActionLabel('Ya, Generate')
                        ->action(function (Collection $records) {
                            // Cek produk yang sudah memiliki barcode
                            $hasBarcode = $records->filter(fn($record) => !empty($record->barcode));

                            if ($hasBarcode->count() > 0) {
                                Notification::make()
                                    ->title('Gagal Generate Barcode!')
                                    ->body('Terdapat ' . $hasBarcode->count() . ' produk yang sudah memiliki barcode. Proses dibatalkan.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // Generate barcode untuk produk yang belum memiliki
                            $count = 0;
                            foreach ($records as $record) {
                                $record->update([
                                    'barcode' => self::generateUniqueBarcode()
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title('Berhasil generate barcode!')
                                ->body("$count produk berhasil di-generate barcodenya.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_label')
                        ->label('Cetak Label')
                        ->icon('heroicon-o-printer')
                        ->requiresConfirmation()
                        ->modalHeading('Cetak Label Produk')
                        ->modalDescription('Masukkan jumlah copy label yang ingin dicetak untuk setiap produk.')
                        ->modalSubmitActionLabel('Ya, Cetak')
                        ->form([
                            Forms\Components\TextInput::make('copies')
                                ->label('Jumlah Copy')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            return self::printLabels($records, (int) $data['copies']);
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_barcode')
                        ->label('Cetak Barcode')
                        ->icon('heroicon-o-printer')
                        ->requiresConfirmation()
                        ->modalHeading('Cetak Barcode')
                        ->modalDescription('Masukkan jumlah copy barcode yang ingin dicetak untuk setiap produk.')
                        ->modalSubmitActionLabel('Ya, Cetak')
                        ->form([
                            Forms\Components\TextInput::make('copies')
                                ->label('Jumlah Copy')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            // Cek produk yang tidak memiliki barcode
                            $withoutBarcode = $records->filter(fn($record) => empty($record->barcode));

                            if ($withoutBarcode->count() > 0) {
                                $productNames = $withoutBarcode->pluck('nama_produk')->take(5)->implode(', ');
                                $remaining = $withoutBarcode->count() > 5 ? ' dan ' . ($withoutBarcode->count() - 5) . ' produk lainnya' : '';

                                Notification::make()
                                    ->title('Tidak Bisa Mencetak Barcode!')
                                    ->body('Terdapat ' . $withoutBarcode->count() . ' produk yang tidak memiliki barcode: ' . $productNames . $remaining . '. Silakan masukkan barcode produk atau gunakan fitur Generate Barcode terlebih dahulu.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }

                            return self::printBarcodes($records, (int) $data['copies']);
                        })
                        ->deselectRecordsAfterCompletion(),
                    // Export Selected
                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('Export Terpilih')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->toArray();

                            return Excel::download(
                                new ProdukExport($ids),
                                'produk-terpilih-' . now()->format('Y-m-d-His') . '.xlsx'
                            );
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Generate unique 13-digit barcode
     */
    public static function generateUniqueBarcode(): string
    {
        do {
            // Generate 13 digit random number
            $barcode = '';
            for ($i = 0; $i < 13; $i++) {
                $barcode .= random_int(0, 9);
            }

            // Check if barcode already exists
            $exists = Produk::where('barcode', $barcode)->exists();
        } while ($exists);

        return $barcode;
    }

    /**
     * Simpan PDF ke storage sementara dan kembalikan URL download.
     * Diperlukan karena Livewire/Filament bulk action tidak bisa
     * langsung mengembalikan StreamedResponse — response-nya diabaikan.
     */
    protected static function pdfToTempDownload(\Barryvdh\DomPDF\PDF $pdf, string $filename): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $pdfContent = $pdf->output();

        return response()->streamDownload(function () use ($pdfContent) {
            echo $pdfContent;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Print label produk untuk etalase
     */
    public static function printLabels(Collection $products, int $copies = 1)
    {
        if ($products->isEmpty()) {
            Notification::make()
                ->title('Tidak Ada Produk')
                ->body('Tidak ada produk yang bisa dicetak labelnya.')
                ->warning()
                ->send();
            return null;
        }

        // Load relasi yang dibutuhkan
        $products->loadMissing([
            'satuanProduk',
            'kategoriProduk',
            'hargaEceran' => fn($q) => $q->where('is_active', true),
            'diskonKuantitas' => fn($q) => $q->where('is_active', true)->orderBy('minimal_qty'),
        ]);

        // Gandakan produk sesuai jumlah copy
        $expandedProducts = collect();
        foreach ($products as $product) {
            for ($i = 0; $i < $copies; $i++) {
                $expandedProducts->push($product);
            }
        }

        $pdf = Pdf::loadView('pdf.label-produk', [
            'products' => $expandedProducts,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return self::pdfToTempDownload($pdf, 'label-produk-' . now()->format('YmdHis') . '.pdf');
    }

    /**
     * Print barcodes to PDF
     */
    public static function printBarcodes(Collection $products, int $copies = 1)
    {
        // Filter hanya produk yang memiliki barcode
        $productsWithBarcode = $products->filter(fn($product) => !empty($product->barcode));

        if ($productsWithBarcode->count() === 0) {
            Notification::make()
                ->title('Tidak Ada Barcode')
                ->body('Tidak ada produk dengan barcode yang bisa dicetak.')
                ->warning()
                ->send();
            return null;
        }

        // Gandakan produk sesuai jumlah copy
        $expandedProducts = collect();
        foreach ($productsWithBarcode as $product) {
            for ($i = 0; $i < $copies; $i++) {
                $expandedProducts->push($product);
            }
        }

        $pdf = Pdf::loadView('pdf.barcode', [
            'products' => $expandedProducts,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return self::pdfToTempDownload($pdf, 'barcode-' . now()->format('YmdHis') . '.pdf');
    }

    /**
     * Cari produk yang stok-nya (kolom produks.stok) tidak sinkron dengan
     * total sisa batch stok_masuks yang aktif. Terjadi kalau ada baris
     * stok_masuks yang dihapus tanpa mengurangi produk.stok (data lama,
     * sebelum hook StokMasuk::deleting ditambahkan).
     *
     * @return Collection<int, array{produk: Produk, stok_tercatat: int, stok_seharusnya: int, selisih: int}>
     */
    public static function getStokMismatches(): Collection
    {
        return Produk::query()
            ->select('produks.*')
            ->selectSub(
                \App\Models\StokMasuk::query()
                    ->selectRaw('COALESCE(SUM(sisa_terkecil), 0)')
                    ->whereColumn('produk_id', 'produks.id')
                    ->where('sisa_terkecil', '>', 0),
                'stok_seharusnya'
            )
            ->get()
            ->filter(fn ($produk) => (int) $produk->stok !== (int) $produk->stok_seharusnya)
            ->map(fn ($produk) => [
                'produk'          => $produk,
                'stok_tercatat'   => (int) $produk->stok,
                'stok_seharusnya' => (int) $produk->stok_seharusnya,
                'selisih'         => (int) $produk->stok - (int) $produk->stok_seharusnya,
            ])
            ->values();
    }

    /**
     * Render tabel HTML analisa stok tidak normal untuk modal normalisasi.
     */
    public static function renderNormalisasiStokTable(Collection $mismatches): HtmlString
    {
        if ($mismatches->isEmpty()) {
            return new HtmlString("
                <div style='padding: 24px; text-align: center; color: #059669; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;'>
                    <strong>Semua stok produk sudah sinkron.</strong><br>
                    <span style='font-size: 13px; color: #6b7280;'>Tidak ditemukan produk dengan stok tidak normal.</span>
                </div>
            ");
        }

        $rows = '';
        foreach ($mismatches as $idx => $m) {
            $produk       = $m['produk'];
            $rowBg        = $idx % 2 === 0 ? '#fff' : '#f9fafb';
            $selisih      = $m['selisih'];
            $selisihColor = $selisih > 0 ? '#dc2626' : '#d97706';
            $selisihSign  = $selisih > 0 ? '+' : '';
            $detailId     = "mgk-normalisasi-detail-{$produk->id}";

            $rows .= "
                <tr style='border-bottom: 1px solid #f3f4f6; background: {$rowBg};'>
                    <td style='padding: 8px 14px; font-size: 12px; color: #374151;'>" . e($produk->nama_produk) . "</td>
                    <td style='padding: 8px 14px; font-size: 12px; color: #6b7280;'>" . e($produk->barcode ?: '—') . "</td>
                    <td style='padding: 8px 14px; font-size: 12px; text-align: center; color: #374151;'>{$m['stok_tercatat']}</td>
                    <td style='padding: 8px 14px; font-size: 12px; text-align: center; color: #059669; font-weight: 600;'>{$m['stok_seharusnya']}</td>
                    <td style='padding: 8px 14px; font-size: 12px; text-align: center; color: {$selisihColor}; font-weight: 700;'>{$selisihSign}{$selisih}</td>
                    <td style='padding: 8px 14px; text-align: center;'>
                        <button type='button'
                            onclick=\"var r=document.getElementById('{$detailId}'); r.style.display = (r.style.display === 'table-row') ? 'none' : 'table-row';\"
                            style='cursor: pointer; background: none; border: none; color: #6b7280; font-size: 16px; line-height: 1; padding: 2px 10px; border-radius: 6px;'
                            onmouseover=\"this.style.background='#e5e7eb'\" onmouseout=\"this.style.background='none'\"
                            title='Lihat detail analisa'
                        >&#8942;</button>
                    </td>
                </tr>
                <tr id='{$detailId}' style='display: none; background: #fafafa; border-bottom: 1px solid #e5e7eb;'>
                    <td colspan='6' style='padding: 12px 18px;'>" . self::buildStokMismatchDetail($produk, $selisih) . "</td>
                </tr>
            ";
        }

        $count = $mismatches->count();

        return new HtmlString("
            <div style='margin-bottom: 12px; padding: 10px 14px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; font-size: 13px; color: #92400e;'>
                Ditemukan <strong>{$count}</strong> produk dengan stok tidak sinkron antara kolom stok produk dan total batch stok masuk yang aktif. Klik <strong>Normalisasikan Sekarang</strong> untuk menyamakan stok produk dengan total batch yang sebenarnya.
            </div>
            <div style='max-height: 420px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px;'>
                <table style='width: 100%; border-collapse: collapse;'>
                    <thead>
                        <tr style='background: #f3f4f6; border-bottom: 1px solid #e5e7eb;'>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: left; color: #6b7280; text-transform: uppercase;'>Nama Produk</th>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: left; color: #6b7280; text-transform: uppercase;'>Barcode</th>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: center; color: #6b7280; text-transform: uppercase;'>Stok Tercatat</th>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: center; color: #6b7280; text-transform: uppercase;'>Stok Seharusnya</th>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: center; color: #6b7280; text-transform: uppercase;'>Selisih</th>
                            <th style='padding: 8px 14px; font-size: 11px; text-align: center; color: #6b7280; text-transform: uppercase;'>&nbsp;</th>
                        </tr>
                    </thead>
                    <tbody>{$rows}</tbody>
                </table>
            </div>
        ");
    }

    /**
     * Bangun keterangan detail (seperti log analisa) untuk satu produk yang stoknya
     * tidak sinkron: histori batch stok_masuks (termasuk yang sudah dihapus) beserta
     * diagnosis kemungkinan penyebab selisihnya.
     */
    protected static function buildStokMismatchDetail(Produk $produk, int $selisih): string
    {
        $batches = \App\Models\StokMasuk::withTrashed()
            ->where('produk_id', $produk->id)
            ->orderBy('tanggal_masuk')
            ->orderBy('id')
            ->get();

        $rows = '';
        $totalSisaTerhapus = 0;

        foreach ($batches as $batch) {
            $isTrashed = $batch->trashed();

            if ($isTrashed) {
                $totalSisaTerhapus += (int) $batch->sisa_terkecil;
            }

            $statusLabel = $isTrashed
                ? 'Dihapus ' . optional($batch->deleted_at)->format('d M Y H:i')
                : 'Aktif';
            $statusColor = $isTrashed ? '#dc2626' : '#059669';
            $tanggalMasuk = $batch->tanggal_masuk
                ? \Carbon\Carbon::parse($batch->tanggal_masuk)->format('d M Y')
                : '—';

            $rows .= "
                <tr style='border-bottom: 1px solid #f3f4f6;'>
                    <td style='padding: 6px 10px; font-size: 11px; color: #6b7280;'>#{$batch->id}</td>
                    <td style='padding: 6px 10px; font-size: 11px; color: #374151;'>{$tanggalMasuk}</td>
                    <td style='padding: 6px 10px; font-size: 11px; text-align: center; color: #374151;'>{$batch->jumlah_terkecil}</td>
                    <td style='padding: 6px 10px; font-size: 11px; text-align: center; color: #374151;'>{$batch->sisa_terkecil}</td>
                    <td style='padding: 6px 10px; font-size: 11px; text-align: center; color: {$statusColor}; font-weight: 600;'>{$statusLabel}</td>
                </tr>
            ";
        }

        if ($batches->isEmpty()) {
            $rows = "<tr><td colspan='5' style='padding: 10px; text-align: center; color: #9ca3af; font-size: 12px;'>Tidak ada histori batch stok masuk untuk produk ini.</td></tr>";
        }

        if ($totalSisaTerhapus > 0 && $selisih > 0 && $totalSisaTerhapus === $selisih) {
            $diagnosis = "Selisih <strong>{$selisih}</strong> unit cocok persis dengan total sisa batch yang <strong>dihapus</strong> (soft delete) — batch tersebut dihapus tanpa ikut mengurangi kolom stok produk, sehingga stok produk menjadi lebih besar dari stok yang sebenarnya tersedia.";
        } elseif ($totalSisaTerhapus > 0) {
            $diagnosis = "Ditemukan batch yang dihapus dengan total sisa <strong>{$totalSisaTerhapus}</strong> unit yang tidak ikut mengurangi stok produk. Ini kemungkinan salah satu penyebab, namun tidak sepenuhnya menjelaskan selisih <strong>{$selisih}</strong> unit — kemungkinan ada penyesuaian stok (opname) atau input manual lain yang turut berkontribusi.";
        } else {
            $diagnosis = "Tidak ditemukan batch stok masuk yang dihapus untuk produk ini. Selisih <strong>{$selisih}</strong> unit kemungkinan berasal dari penyesuaian stok manual (stok opname) atau input awal yang tidak melalui mekanisme stok masuk normal.";
        }

        return "
            <div style='font-size: 12px; color: #92400e; margin-bottom: 10px; line-height: 1.5;'>{$diagnosis}</div>
            <div style='border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; background: #fff;'>
                <table style='width: 100%; border-collapse: collapse;'>
                    <thead>
                        <tr style='background: #f9fafb;'>
                            <th style='padding: 6px 10px; font-size: 10px; text-align: left; color: #9ca3af; text-transform: uppercase;'>ID Batch</th>
                            <th style='padding: 6px 10px; font-size: 10px; text-align: left; color: #9ca3af; text-transform: uppercase;'>Tgl Masuk</th>
                            <th style='padding: 6px 10px; font-size: 10px; text-align: center; color: #9ca3af; text-transform: uppercase;'>Jumlah Masuk</th>
                            <th style='padding: 6px 10px; font-size: 10px; text-align: center; color: #9ca3af; text-transform: uppercase;'>Sisa Terakhir</th>
                            <th style='padding: 6px 10px; font-size: 10px; text-align: center; color: #9ca3af; text-transform: uppercase;'>Status</th>
                        </tr>
                    </thead>
                    <tbody>{$rows}</tbody>
                </table>
            </div>
        ";
    }

    /**
     * Normalisasi: samakan produk.stok dengan total sisa batch stok_masuks aktif.
     * Dijalankan ulang di dalam action (bukan memakai data modal yang mungkin sudah basi).
     */
    public static function normalisasiStok(): int
    {
        $mismatches = self::getStokMismatches();

        if ($mismatches->isEmpty()) {
            return 0;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($mismatches) {
            foreach ($mismatches as $m) {
                $m['produk']->update(['stok' => $m['stok_seharusnya']]);
            }
        });

        return $mismatches->count();
    }

    /**
     * Generate SKU berdasarkan nama produk
     */
    public static function generateSkuFromName(string $namaProduk): string
    {
        // Ambil kata pertama dari nama produk
        $words = explode(' ', trim($namaProduk));
        $firstWord = ucfirst($words[0]); // "Detergen"

        // Tambahkan prefix + kata pertama + random unik
        do {
            $sku = 'PRD-' . $firstWord . '-' . strtoupper(Str::random(5));

            $exists = Produk::where('kode_produk', $sku)->exists();
        } while ($exists);

        return $sku;
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['kode_produk']) && !empty($data['nama_produk'])) {
            $data['kode_produk'] = self::generateSkuFromName($data['nama_produk']);
        }

        return $data;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'kategoriProduk',
                'satuanProduk',
            ])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    // public static function canAccess(): bool
    // {
    //     return auth()->user()?->hasRole('admin');
    // }

    public static function getRelations(): array
    {
        return [
            RelationManagers\DiskonKuantitasRelationManager::class,
            RelationManagers\HargaEceranRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProduks::route('/'),
            'create' => Pages\CreateProduk::route('/create'),
            'edit' => Pages\EditProduk::route('/{record}/edit'),
        ];
    }
}
