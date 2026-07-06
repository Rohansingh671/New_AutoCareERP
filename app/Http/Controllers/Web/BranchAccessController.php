<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BranchAccess;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BranchAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BranchAccessController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $branchAccesses = BranchAccess::where('company_id', $companyId)
            ->orderBy('name')
            ->get();

        return view('branch-access.index', compact('branchAccesses'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $request->merge([
            'url' => rtrim((string) $request->input('url'), '/'),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branch_accesses')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
            'url' => [
                'required',
                'string',
                'max:255',
                'url',
                'starts_with:https://',
                Rule::unique('branch_accesses')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
            'username' => ['required', 'string', 'max:255', 'email'],
            'password' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        BranchAccess::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'url' => rtrim($validated['url'], '/'),
            'username' => $validated['username'],
            'password_encrypted' => Crypt::encryptString($validated['password']),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()->route('branch-access.index')->with('success', 'Branch access added successfully.');
    }

    public function update(Request $request, BranchAccess $branchAccess)
    {
        $companyId = auth()->user()->company_id;

        if ($branchAccess->company_id !== $companyId) {
            abort(403);
        }

        $request->merge([
            'url' => rtrim((string) $request->input('url'), '/'),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branch_accesses')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($branchAccess->id),
            ],
            'url' => [
                'required',
                'string',
                'max:255',
                'url',
                'starts_with:https://',
                Rule::unique('branch_accesses')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($branchAccess->id),
            ],
            'username' => ['required', 'string', 'max:255', 'email'],
            'password' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'url' => rtrim($validated['url'], '/'),
            'username' => $validated['username'],
            'remarks' => $validated['remarks'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $updateData['password_encrypted'] = Crypt::encryptString($validated['password']);
        }

        $branchAccess->update($updateData);

        return redirect()->route('branch-access.index')->with('success', 'Branch access updated successfully.');
    }

    public function destroy(BranchAccess $branchAccess)
    {
        $companyId = auth()->user()->company_id;

        if ($branchAccess->company_id !== $companyId) {
            abort(403);
        }

        $branchAccess->delete();

        return redirect()->route('branch-access.index')->with('success', 'Branch access deleted successfully.');
    }

    public function open(Request $request, BranchAccess $branchAccess)
    {
        $companyId = auth()->user()->company_id;

        if ($branchAccess->company_id !== $companyId) {
            abort(403);
        }

        if (!config('branch-access.secret')) {
            return back()->with('error', 'Branch access secret is not configured.');
        }

        $targetHost = parse_url($branchAccess->url, PHP_URL_HOST);
        if (!$targetHost) {
            return back()->with('error', 'Branch URL is invalid.');
        }

        $expiresAt = now()->addSeconds((int) config('branch-access.token_ttl'));
        $loginEmail = $branchAccess->username;

        $payload = [
            'iss' => config('app.url'),
            'aud' => $targetHost,
            'sub' => $loginEmail,
            'iat' => now()->timestamp,
            'exp' => $expiresAt->timestamp,
            'nonce' => (string) Str::uuid(),
        ];

        $token = BranchAccessToken::encode($payload);

        $redirectUrl = rtrim($branchAccess->url, '/') . '/branch-access/consume?token=' . urlencode($token);

        return redirect()->away($redirectUrl);
    }

    public function consume(Request $request)
    {
        $token = $request->query('token');
        if (!$token || !is_string($token)) {
            return $this->tokenError('Missing branch access token.');
        }

        $payload = BranchAccessToken::decode($token);
        if (!$payload) {
            return $this->tokenError('Invalid or expired branch access token.');
        }

        if (!isset($payload['exp']) || now()->timestamp > (int) $payload['exp']) {
            return $this->tokenError('Branch access token has expired.');
        }

        $expectedHost = $request->getHost();
        if (($payload['aud'] ?? null) !== $expectedHost) {
            return $this->tokenError('Branch access token is not valid for this host.');
        }

        $email = $payload['sub'] ?? null;
        if (!$email || !is_string($email)) {
            return $this->tokenError('Branch access token is missing user information.');
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return $this->tokenError('No matching user found for branch access.');
        }

        if (!$user->is_active) {
            return $this->tokenError('This account has been deactivated.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLogger::log('login', null, 'User logged in via branch access');

        return redirect()->route('dashboard');
    }

    private function tokenError(string $message)
    {
        return response()->view('branch-access.error', ['message' => $message], 403);
    }
}
