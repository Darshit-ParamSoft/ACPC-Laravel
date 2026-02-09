<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuthSetting;
use App\Models\EmailMaster;
use App\Models\PasswordRule;
use App\Models\RoleFormPermission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AuthSettingController extends Controller
{
    /* =========================
       PERMISSION CHECK (NO LOGIC CHANGE)
    ==========================*/
    private function checkPermission($action = 'view')
    {
        $permission = RoleFormPermission::where('role_id', auth()->user()->role_id)
            ->whereHas('form', function ($q) {
                $q->where('form_code', 'SAUTH');
            })
            ->first();

        if (!$permission) {
            return redirect()->route('home')
                ->with('error', 'You do not have permission to access this page.')
                ->send();
        }

        if (
            ($action === 'view' && !$permission->can_view) ||
            ($action === 'add' && !$permission->can_add) ||
            ($action === 'edit' && !$permission->can_edit) ||
            ($action === 'delete' && !$permission->can_delete)
        ) {
            return redirect()->route('home')
                ->with('error', 'Unauthorized access.')
                ->send();
        }

        return $permission;
    }


    public function index()
    {
        $title = 'Auth-Settings';
        // Fetch permissions for ROLE MASTER screen
        $permissions = $this->checkPermission('view');

        return view('master.AuthSettings.setting', compact('title', 'permissions'));
    }

    /* =========================
       GET AUTH SETTINGS
    ==========================*/
    public function getAuthenticationSettings()
    {
        $settings = AuthSetting::where('IsActive', 1)->get();

        return response()->json(
            $settings->map(function ($s) {
                return [
                    'authSettingId' => $s->AuthSettingId,
                    'authCode'      => $s->AuthCode,
                    'isEnabled'     => (bool) $s->IsEnabled,
                    'otpattempt'    => $s->OTPAttempt,
                    'otpresetTime'  => $s->OTPResetTime,
                    'otpexpiryTime' => $s->OTPExpiryTime,
                ];
            })
        );
    }

    /* =========================
       UPDATE AUTH SETTINGS
    ==========================*/
    public function updateAuthenticationSettings(Request $request)
    {
        $data = $request->validate([
            '*.AuthSettingId' => 'required|integer',
            '*.AuthCode' => 'required|string',
            '*.IsEnabled' => 'required|boolean',
            '*.Otpattempt' => 'nullable|integer',
            '*.OtpresetTime' => 'nullable|integer',
            '*.OtpexpiryTime' => 'nullable|integer',
        ]);

        DB::beginTransaction();
        try {
            foreach ($data as $item) {
                AuthSetting::updateOrCreate(
                    ['AuthSettingId' => $item['AuthSettingId']],
                    [
                        'AuthCode'       => $item['AuthCode'],
                        'IsEnabled'      => $item['IsEnabled'] ? 1 : 0,
                        'OTPAttempt'     => $item['Otpattempt'] ?? null,
                        'OTPResetTime'   => $item['OtpresetTime'] ?? null,
                        'OTPExpiryTime' => $item['OtpexpiryTime'] ?? null,
                        'UpdatedOn'      => Carbon::now()
                    ]
                );
            }

            DB::commit();
            return response()->json([
                'result' => true,
                'message' => 'Authentication settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'result' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /* =========================
       GET PASSWORD RULES
    ==========================*/
    public function getPasswordRules()
    {
        return response()->json(
            PasswordRule::all()->map(function ($r) {
                return [
                    'ruleId'    => $r->RuleId,
                    'ruleCode'  => $r->RuleCode,
                    'ruleValue' => $r->RuleValue,
                    'isEnabled' => (bool) $r->IsEnabled
                ];
            })
        );
    }

    /* =========================
       UPDATE PASSWORD RULES
    ==========================*/
    public function updatePasswordRules(Request $request)
    {
        try {
            // Log incoming data for debugging
            Log::info('Password Rules Update Request:', $request->all());

            // Validate the incoming data
            $data = $request->validate([
                '*.RuleId' => 'required|integer',
                '*.RuleCode' => 'required|string',
                '*.IsEnabled' => 'required|boolean',
                '*.RuleValue' => 'required|integer',
            ]);

            DB::beginTransaction();

            $updatedCount = 0;
            foreach ($data as $rule) {
                // Define rule names based on rule codes
                $ruleNameMap = [
                    'MIN_LENGTH' => 'Minimum Length',
                    'UPPERCASE' => 'Uppercase Letters',
                    'LOWERCASE' => 'Lowercase Letters',
                    'NUMBER' => 'Numbers',
                    'SPECIAL_CHAR' => 'Special Characters'
                ];

                $ruleName = $ruleNameMap[$rule['RuleCode']] ?? $rule['RuleCode'];

                $updated = PasswordRule::updateOrCreate(
                    ['RuleId' => $rule['RuleId']],
                    [
                        'RuleCode'  => $rule['RuleCode'],
                        'RuleName'  => $ruleName, // Added RuleName
                        'RuleValue' => $rule['RuleValue'],
                        'IsEnabled' => $rule['IsEnabled'] ? 1 : 0,
                        'UpdatedOn' => Carbon::now()
                    ]
                );

                if ($updated) {
                    $updatedCount++;
                }
            }

            DB::commit();

            Log::info("Password rules updated successfully. Updated {$updatedCount} rules.");

            return response()->json([
                'result' => true,
                'message' => 'Password rules updated successfully',
                'updatedCount' => $updatedCount
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            Log::error('Validation error in updatePasswordRules:', $e->errors());
            return response()->json([
                'result' => false,
                'message' => 'Validation error: ' . implode(', ', array_flatten($e->errors())),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating password rules:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'result' => false,
                'message' => 'Error updating password rules: ' . $e->getMessage()
            ], 500);
        }
    }

    /* ================================
       GET EMAIL CONFIG (EDIT MODE)
    ================================= */
    public function getEmailConfig()
    {
        $config = EmailMaster::whereNull('deletedDate')
            ->where('isActive', 1)
            ->first();

        return response()->json([
            'result' => true,
            'data'   => $config
        ]);
    }

    /* ================================
       SAVE / UPDATE EMAIL CONFIG
    ================================= */
    public function saveEmailConfig(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email'       => 'required|email',
            'appPassword' => 'required|string|max:16|min:16',
            'smtpPort' => 'required|integer|digits:3',
            'smtpServer'  => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'result' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $emailConfig = EmailMaster::whereNull('deletedDate')->first();

        if ($emailConfig) {
            // UPDATE
            $emailConfig->update([
                'email'       => $request->email,
                'appPassword' => $request->appPassword,
                'smtpPort'    => $request->smtpPort,
                'smtpServer'  => $request->smtpServer,
                'isActive'    => 1,
                'updateDate'  => now(),
                'lastModify'  => Auth::id() ?? 1,
            ]);

            $message = 'Email configuration updated successfully';
        } else {
            // INSERT
            EmailMaster::create([
                'email'       => $request->email,
                'appPassword' => $request->appPassword,
                'smtpPort'    => $request->smtpPort,
                'smtpServer'  => $request->smtpServer,
                'isActive'    => 1,
                'lastModify'  => Auth::id() ?? 1,
                'createdBy'   => Auth::id() ?? 1,
                'createdDate' => now(),
            ]);

            $message = 'Email configuration saved successfully';
        }

        return response()->json([
            'result'  => true,
            'message' => $message
        ]);
    }
}
