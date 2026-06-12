#!/bin/sh
# ^^^ GANTI dari #!/bin/bash ke #!/bin/sh (Alpine tidak punya bash!)
# JANGAN gunakan set -e agar script tidak berhenti saat ada error non-fatal

echo "=========================================="
echo "🚀 MegaKasir Docker Entrypoint"
echo "=========================================="

cd /app

# ──────────────────────────────────────────────
# 1. Install composer dependencies (jika belum)
# ──────────────────────────────────────────────
if [ -f "composer.json" ] && [ ! -d "vendor" ]; then
    echo "📦 Installing Composer dependencies..."
    composer install --optimize-autoloader --no-interaction
fi

# ──────────────────────────────────────────────
# 2. Pastikan storage & cache directory ada
# ──────────────────────────────────────────────
echo "📁 Memastikan direktori storage..."
mkdir -p storage/logs \
         storage/framework/cache \
         storage/framework/sessions \
         storage/framework/views \
         bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# ──────────────────────────────────────────────
# 3. Copy .env jika belum ada
# ──────────────────────────────────────────────
if [ ! -f ".env" ]; then
    if [ -f ".env.example" ]; then
        echo "📋 Menyalin .env.example ke .env..."
        cp .env.example .env

        echo "🔑 Generating APP_KEY..."
        php artisan key:generate --no-interaction
    fi
else
    if ! grep -q "APP_KEY=base64:" .env; then
        echo "🔑 APP_KEY tidak ditemukan, generating..."
        php artisan key:generate --no-interaction
    fi
fi

# ──────────────────────────────────────────────
# 4. Git safe directory
# ──────────────────────────────────────────────
git config --global --add safe.directory /app 2>/dev/null || true

# ──────────────────────────────────────────────
# 4.5. Pre-cache Laravel untuk menghindari timeout
# ──────────────────────────────────────────────
echo "⚡ Pre-caching Laravel..."
php artisan config:cache 2>/dev/null || true
php artisan route:cache 2>/dev/null || true
php artisan view:cache 2>/dev/null || true
php artisan event:cache 2>/dev/null || true
echo "✅ Cache generated"

# ──────────────────────────────────────────────
# 5. Start FrankenPHP di background terlebih dahulu
# ──────────────────────────────────────────────
echo "🌐 Starting FrankenPHP server..."
frankenphp run --config /etc/caddy/Caddyfile &
FRANKENPHP_PID=$!

sleep 3

if ! kill -0 $FRANKENPHP_PID 2>/dev/null; then
    echo "❌ FrankenPHP gagal start!"
    exit 1
fi

echo "✅ FrankenPHP running (PID: $FRANKENPHP_PID)"

# ──────────────────────────────────────────────
# 5.5. Jalankan Queue Worker di background
# ──────────────────────────────────────────────
echo "⚙️  Starting Laravel Queue Worker..."
php artisan queue:work \
    --sleep=3 \
    --tries=1 \
    --timeout=3600 \
    --max-jobs=1000 \
    --memory=512 \
    --queue=default \
    >> /app/storage/logs/queue-worker.log 2>&1 &
QUEUE_WORKER_PID=$!
echo "✅ Queue Worker running (PID: $QUEUE_WORKER_PID)"

# ──────────────────────────────────────────────
# 6. Jalankan instalasi di background
# ──────────────────────────────────────────────
(
    INSTALL_LOCK="/app/storage/.docker-installed"

    if [ "$FORCE_REINSTALL" = "true" ] || [ "$FORCE_REINSTALL" = "1" ]; then
        echo "🔄 FORCE_REINSTALL detected, menghapus lock file..."
        rm -f "$INSTALL_LOCK"
    fi

    if [ ! -f "$INSTALL_LOCK" ]; then
        echo "=========================================="
        echo "🆕 Pertama kali berjalan, menjalankan auto install..."
        echo "=========================================="

        echo "⏳ Menunggu PostgreSQL ready..."
        MAX_RETRIES=30
        RETRY_COUNT=0
        until php artisan db:monitor --databases=pgsql 2>/dev/null || [ $RETRY_COUNT -eq $MAX_RETRIES ]; do
            echo "   Retry $((RETRY_COUNT+1))/$MAX_RETRIES..."
            RETRY_COUNT=$((RETRY_COUNT+1))
            sleep 2
        done

        if [ $RETRY_COUNT -eq $MAX_RETRIES ]; then
            echo "❌ Database tidak ready setelah $MAX_RETRIES percobaan"
            exit 1
        fi

        echo "🚀 Menjalankan php artisan pos:install --fresh --optimize..."
        php artisan pos:install --fresh --optimize

        echo ""
        echo "🛡️  Menjalankan Filament Shield setup..."
        PANEL_ID="admin"

        echo "   → shield:install ${PANEL_ID}..."
        php artisan shield:install ${PANEL_ID} --no-interaction 2>/dev/null \
            || php artisan shield:install ${PANEL_ID} 2>/dev/null \
            || echo "   ⚠️  shield:install dilewati (mungkin sudah terinstall)"

        echo "   → shield:generate --all --panel=${PANEL_ID}..."
        php artisan shield:generate --all --panel=${PANEL_ID} --no-interaction 2>/dev/null \
            || php artisan shield:generate --all --no-interaction 2>/dev/null \
            || echo "   ⚠️  shield:generate dilewati"

        echo "   → shield:super-admin --user=1 --panel=${PANEL_ID}..."
        php artisan shield:super-admin --user=1 --panel=${PANEL_ID} --no-interaction 2>/dev/null \
            || php artisan shield:super-admin --user=1 --no-interaction 2>/dev/null \
            || echo "   ⚠️  shield:super-admin dilewati"

        echo "✅ Shield setup selesai"

        echo "🔗 Membuat storage link..."
        if [ ! -L "public/storage" ]; then
            php artisan storage:link 2>/dev/null || true
            echo "✅ Storage link dibuat"
        else
            echo "⚠️  Storage link sudah ada, dilewati"
        fi

        echo "📦 Building assets if missing..."
        if [ ! -d "public/build" ]; then
            npm run build
        fi

        echo "⚡ Optimizing..."
        php artisan optimize:clear 2>/dev/null || true
        php artisan optimize 2>/dev/null || true

        touch "$INSTALL_LOCK"
        date > "$INSTALL_LOCK"

        echo "=========================================="
        echo "✅ Auto install selesai!"
        echo "=========================================="
    else
        echo "✅ Instalasi sudah pernah dijalankan, skip auto install."
        echo "   (Hapus storage/.docker-installed untuk install ulang)"

        echo "📊 Menjalankan migration baru..."
        php artisan migrate --force 2>/dev/null || true
    fi
) &

echo "=========================================="
echo "🎉 MegaKasir siap!"
echo "   HTTP  → http://localhost:8000"
echo "   HTTPS → https://localhost:8443"
echo "=========================================="
echo ""
echo "ℹ️  Instalasi berjalan di background..."
echo "    Gunakan: docker logs -f megakasir-app"

# ──────────────────────────────────────────────
# 7. Wait for FrankenPHP process
# ──────────────────────────────────────────────
wait $FRANKENPHP_PID
