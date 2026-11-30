<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\DelaySettings;
use Illuminate\View\View;

/** Read-only page: shows the delay rules the system is using. They cannot be edited here. */
class SettingController extends Controller
{
    public function edit(DelaySettings $settings): View
    {
        return view('admin.settings', ['cfg' => $settings->get()]);
    }
}
