<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\FraudFlag;
use App\Models\HrProfile;
use App\Models\WorkExperience;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'stats' => [
                'companies'      => Company::count(),
                'active_hr'      => HrProfile::where('status', 'active')->count(),
                'experiences'    => WorkExperience::count(),
                'open_fraud'     => FraudFlag::where('status', 'open')->count(),
                'critical_fraud' => FraudFlag::where('status', 'open')->where('severity', 'critical')->count(),
            ],
            'recentActivity' => AuditLog::orderByDesc('id')->limit(10)->get(),
            'openFraud'      => FraudFlag::where('status', 'open')
                                  ->orderByDesc('created_at')->limit(8)->get(),
        ]);
    }
}
