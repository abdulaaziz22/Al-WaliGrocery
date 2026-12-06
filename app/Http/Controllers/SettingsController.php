<?php
namespace App\Http\Controllers;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit() { return view('settings.edit', ['s' => Setting::store(), 'raw' => Setting::val('store_accounts', '')]); }

    public function update(Request $r)
    {
        $d = $r->validate(['store_name' => 'required|string|max:100', 'store_location' => 'nullable|string|max:150', 'store_phone' => 'nullable|string|max:60',
                           'store_accounts' => 'nullable|string|max:500', 'receipt_footer' => 'nullable|string|max:200',
                           'currency' => 'required|in:SAR,YER']);
        Setting::put($d);
        return back()->with('ok', 'تم حفظ بيانات المتجر');
    }
}
