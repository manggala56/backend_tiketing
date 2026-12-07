<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\MitraPanelProvider;
use App\Providers\Filament\TeknisiPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    MitraPanelProvider::class,
    TeknisiPanelProvider::class,
];
