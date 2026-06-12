import preset from '../../../../vendor/filament/filament/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/Clusters/DataProduk/**/*.php',
        './resources/views/filament/clusters/data-produk/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
    ],
}
