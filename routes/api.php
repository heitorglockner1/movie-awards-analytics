<?php

declare(strict_types=1);

use App\Http\AwardIntervalsController;
use Illuminate\Support\Facades\Route;

Route::get('v1/producers/award-intervals', AwardIntervalsController::class);
