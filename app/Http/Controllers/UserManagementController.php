<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdminAccess();
        $this->validateSearchQuery($request);

        $query = $this->staffQuery($request);
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50], true)
            ? (int) $request->query('per_page') : 10;
        $users = $query->orderBy('nama_lengkap')->paginate($perPage)->withQueryString();
        $roles = collect(['sanitarian', 'petugas', 'admin']);

        return view('users.index', compact('users', 'roles'));
    }

    public function indexWarga(Request $request): View
    {
        $this->ensureAdminAccess();
        $this->validateSearchQuery($request);

        $query = User::query()
            ->select([
                'id_user',
                'nama_lengkap',
                'username',
                'email',
                'no_telepon',
                'id_desa',
                'is_active',
                'created_at',
            ])
            ->with('desa:id_desa,nama_desa')
            ->where(function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('role', 'warga')
                        ->where(function (Builder $query): void {
                            $query->whereNull('roles')
                                ->orWhereJsonLength('roles', 0)
                                ->orWhere(function (Builder $query): void {
                                    $query->whereJsonContains('roles', 'warga')
                                        ->whereJsonLength('roles', 1);
                                });
                        });
                })->orWhere(function (Builder $query): void {
                    $query->whereJsonContains('roles', 'warga')
                        ->whereJsonLength('roles', 1);
                });
            });
        $search = trim((string) $request->query('q'));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhereHas('desa', function (Builder $desaQuery) use ($search): void {
                        $desaQuery->where('nama_desa', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50], true)
            ? (int) $request->query('per_page') : 10;
        $wargas = $query->orderBy('nama_lengkap')->paginate($perPage)->withQueryString();

        return view('warga.index', compact('wargas'));
    }

    public function showWarga(User $user): View
    {
        $this->ensureAdminAccess();
        $this->ensureWargaAccount($user);
        $user->load('desa:id_desa,nama_desa');

        return view('warga.show', compact('user'));
    }

    public function resetWargaPassword(User $user): RedirectResponse
    {
        $this->ensureAdminAccess();
        $this->ensureWargaAccount($user);

        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($user, $temporaryPassword): void {
            $account = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $account->update(['password' => $temporaryPassword]);
            $account->mobileTokens()->delete();
        });

        return redirect()->route('warga.index')
            ->with('success', "Kata sandi sementara {$user->nama_lengkap}: {$temporaryPassword}. Sampaikan melalui saluran aman.");
    }

    public function create()
    {
        $this->ensureAdminAccess();

        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdminAccess();

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150', 'regex:/^(?=.*\pL)[\pL\s]+$/u'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:app_users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:app_users,email'],
            'password' => ['required', 'string', 'min:8'],
            'no_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9]+$/', 'unique:app_users,no_telepon'],
            'roles' => ['required', 'array', 'min:1', 'distinct'],
            'roles.*' => ['string', Rule::in(['sanitarian', 'petugas', 'admin'])],
            'alamat' => ['nullable', 'string', 'max:500', 'regex:/^[\pL\pN\s]*$/u'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'alamat.regex' => 'Alamat hanya boleh berisi huruf, angka, dan spasi.',
        ]);

        $roles = collect($data['roles'])->unique();
        $data['role'] = $roles->implode(',');
        unset($data['roles']);
        $data['wilayah_kerja'] = 'Sumbersari';
        $data['is_active'] = true;
        if ($request->hasFile('foto')) {
            $photoPath = $request->file('foto')->store('petugas', 'public');

            if ($photoPath === false) {
                throw new RuntimeException('Gagal menyimpan foto profil petugas.');
            }

            $data['foto'] = $photoPath;
        }

        User::create($data);

        $successMessage = $data['role'] === 'admin'
            ? 'Akun admin berhasil dibuat.'
            : 'Akun petugas sanitasi berhasil dibuat.';

        return redirect()->route('users.index')->with('success', $successMessage);
    }

    public function edit(User $user): View
    {
        $this->ensureAdminAccess();
        $this->ensureStaffAccount($user);

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdminAccess();
        $this->ensureStaffAccount($user);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('app_users', 'username')->ignore($user->id_user, 'id_user')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('app_users', 'email')->ignore($user->id_user, 'id_user')],
            'password' => ['nullable', 'string', 'min:8'],
            'no_telepon' => ['required', 'string', 'max:20', Rule::unique('app_users', 'no_telepon')->ignore($user->id_user, 'id_user')],
            'roles' => ['required', 'array', 'min:1', 'distinct'],
            'roles.*' => ['string', Rule::in(['sanitarian', 'petugas', 'admin'])],
            'alamat' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['role'] = collect($data['roles'])->unique()->implode(',');
        unset($data['roles']);
        $data['wilayah_kerja'] = 'Sumbersari';

        if (blank($data['password'])) {
            unset($data['password']);
        }

        $oldPhoto = $user->foto;
        $newPhoto = null;

        if ($request->hasFile('foto')) {
            $newPhoto = $request->file('foto')->store('petugas', 'public');

            if ($newPhoto === false) {
                throw new RuntimeException('Gagal menyimpan foto profil petugas.');
            }

            $data['foto'] = $newPhoto;
        }

        $user->update($data);

        if ($newPhoto !== null && $oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('users.index')->with('success', 'Data petugas sanitasi berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureAdminAccess();
        $this->ensureStaffAccount($user);

        $user->forceDelete();

        return redirect()->route('users.index')->with('success', 'Akun berhasil dihapus secara permanen.');
    }

    public function show(User $user): View
    {
        $this->ensureAdminAccess();
        $this->ensureStaffAccount($user);

        return view('users.show', compact('user'));
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $this->ensureAdminAccess();
        $this->ensureStaffAccount($user);

        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($user, $temporaryPassword): void {
            $account = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $account->update(['password' => $temporaryPassword]);
            $account->mobileTokens()->delete();
        });

        return redirect()->route('users.index')
            ->with('success', "Kata sandi sementara {$user->nama_lengkap}: {$temporaryPassword}. Sampaikan melalui saluran aman.");
    }

    public function export(Request $request)
    {
        $this->ensureAdminAccess();
        $this->validateSearchQuery($request);

        $users = $this->staffQuery($request)->orderBy('nama_lengkap')->get();
        $filename = 'daftar-petugas-'.now()->format('Y-m-d').'.csv';

        return CsvExport::streamDownload($filename, static function ($handle) use ($users): void {
            CsvExport::writeRow($handle, [
                'Nama Lengkap',
                'ID Akun',
                'Username',
                'Email',
                'No. HP',
                'Peran',
                'Wilayah Kerja',
                'Status',
                'Tanggal Dibuat',
            ]);

            foreach ($users as $user) {
                $roles = implode(' + ', array_map(
                    static fn (string $role): string => ucwords(str_replace('_', ' ', $role)),
                    $user->roles(),
                ));

                CsvExport::writeRow($handle, [
                    $user->nama_lengkap,
                    CsvExport::asText($user->id_user),
                    $user->username,
                    $user->email,
                    CsvExport::asText($user->no_telepon),
                    $roles,
                    $user->wilayah_kerja,
                    $user->is_active ? 'Aktif' : 'Nonaktif',
                    $user->created_at?->format('d/m/Y H:i'),
                ]);
            }
        });
    }

    private function staffQuery(Request $request): Builder
    {
        $query = User::query()->where(function (Builder $builder): void {
            $builder->where('role', 'like', '%admin%')
                ->orWhere('role', 'like', '%petugas%')
                ->orWhere('role', 'like', '%sanitarian%');
        });
        $search = trim((string) $request->query('q'));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('id_user', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $role = $request->query('role');
            $matchingRoles = in_array($role, ['petugas', 'sanitarian'], true)
                ? ['petugas', 'sanitarian'] : [$role];

            $query->where(function (Builder $builder) use ($matchingRoles): void {
                $builder->whereIn('role', $matchingRoles);

                foreach ($matchingRoles as $matchingRole) {
                    $builder->orWhere('role', 'like', "{$matchingRole},%")
                        ->orWhere('role', 'like', "%,{$matchingRole}")
                        ->orWhere('role', 'like', "%,{$matchingRole},%");
                }
            });
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('is_active', false);
        }

        return $query;
    }

    private function ensureAdminAccess(): void
    {
        abort_unless(request()->user()?->isAdmin(), 403);
    }

    private function validateSearchQuery(Request $request): void
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pN\s-]+$/u'],
        ], [
            'q.regex' => 'Pencarian hanya boleh berisi huruf, angka, spasi, dan tanda hubung (-).',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);
    }

    private function ensureWargaAccount(User $user): void
    {
        abort_unless($user->roles() === ['warga'], 404);
    }

    private function ensureStaffAccount(User $user): void
    {
        abort_unless($user->isAdmin() || $user->isSanitarian(), 404);
    }
}
