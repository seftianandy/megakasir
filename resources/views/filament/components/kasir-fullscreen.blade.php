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

    /* Beri padding kiri-kanan */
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
</style>
@endif
