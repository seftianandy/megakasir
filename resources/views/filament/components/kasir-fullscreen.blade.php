@if (request()->routeIs('filament.admin.pages.kasir'))
<style>
    .fi-topbar{
        display:none !important;
    }

    .fi-sidebar{
        display:none !important;
    }

    /* Hilangkan ruang header yang kosong */
    .fi-main{
        padding-top: 0.25rem !important;
    }

    /* Desktop: padding kecil */
    .fi-page{
        max-width:100% !important;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
    }

    @media (min-width: 1024px) {
        .fi-page{
            padding-left: 0.25rem !important;
            padding-right: 0.25rem !important;
        }
    }

    /* Mobile: hilangkan semua padding agar mobile shell bisa full-bleed */
    @media (max-width: 1023px) {
        .fi-main {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }
        .fi-page {
            padding-left: 0 !important;
            padding-right: 0 !important;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }
        .fi-page-header {
            display: none !important;
        }
        /* Pastikan body tidak ada overflow saat mobile payment overlay */
        body {
            overflow: hidden;
        }
    }
</style>
@endif
