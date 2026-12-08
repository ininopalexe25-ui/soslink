<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\EmergencyContact;
use App\Models\FavoriteService;
use App\Models\Location;
use App\Models\Report;
use App\Models\SavedPlace;
use App\Models\User;
use App\Services\ContactListService;

final class UserController extends Controller
{
    private function userId(): int
    {
        return (int) Auth::id();
    }

    public function dashboard(): void
    {
        $userId = $this->userId();
        $reports = Report::byUser($userId);
        $counts = ['new' => 0, 'queued' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];
        foreach ($reports as $report) {
            if (isset($counts[$report['status']])) {
                $counts[$report['status']]++;
            }
        }

        $chart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => ['Baru', 'Antrean', 'Diproses', 'Selesai', 'Ditolak'],
                'datasets' => [[
                    'data' => array_values($counts),
                    'backgroundColor' => ['#24364B', '#B93840', '#D99A3C', '#2E9E6B', '#9AA3AD'],
                    'borderWidth' => 0,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['position' => 'bottom']],
            ],
        ];

        $this->view('user/dashboard', [
            'title' => 'Dashboard',
            'reports' => array_slice($reports, 0, 5),
            'counts' => $counts,
            'savedCount' => SavedPlace::count($userId),
            'favoriteCount' => FavoriteService::count($userId),
            'contactCount' => count(ContactListService::merged($userId)),
            'chartData' => json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG),
        ], 'user');
    }

    public function reports(): void
    {
        $status = (string) Request::get('status', '');
        $reports = Report::byUser($this->userId());
        if ($status !== '') {
            $reports = array_values(array_filter($reports, static fn(array $r): bool => $r['status'] === $status));
        }

        $this->view('user/reports', [
            'title' => 'Laporan Saya',
            'reports' => $reports,
            'status' => $status,
        ], 'user');
    }

    public function contacts(): void
    {
        $this->view('user/contacts', [
            'title' => 'Kontak Darurat',
            'contacts' => ContactListService::merged($this->userId()),
            'categories' => Category::operational(),
        ], 'user');
    }

    public function contactStore(): void
    {
        Csrf::validate();
        $data = [
            'name' => Request::input('name'),
            'phone' => Request::input('phone'),
            'category_id' => Request::input('category_id'),
            'description' => Request::input('description'),
        ];
        $errors = Validator::validate($data, [
            'name' => 'required|min:3|max:100',
            'phone' => 'required|min:5|max:30',
        ]);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('user/contacts');
        }

        EmergencyContact::create($this->userId(), $data);
        Session::flash('success', 'Kontak darurat berhasil ditambahkan.');
        $this->redirect('user/contacts');
    }

    public function contactDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        if (ContactListService::removePersonal($this->userId(), $id)) {
            Session::flash('success', 'Kontak berhasil dihapus.');
        } else {
            Session::flash('error', 'Kontak tidak ditemukan.');
        }
        $this->redirect('user/contacts');
    }

    public function saved(): void
    {
        $this->view('user/saved', [
            'title' => 'Tempat Tersimpan',
            'places' => SavedPlace::byUser($this->userId()),
            'locations' => Location::operational(),
        ], 'user');
    }

    public function savedAdd(): void
    {
        Csrf::validate();
        $locationId = (int) Request::post('location_id', 0);
        if ($locationId > 0 && SavedPlace::add($this->userId(), $locationId, (string) Request::post('label', ''))) {
            Session::flash('success', 'Lokasi berhasil disimpan.');
        } else {
            Session::flash('error', 'Lokasi sudah tersimpan atau tidak valid.');
        }
        $this->redirect('user/saved');
    }

    public function savedDelete(): void
    {
        Csrf::validate();
        $id = (int) Request::post('id', 0);
        if (SavedPlace::delete($id, $this->userId())) {
            Session::flash('success', 'Tempat berhasil dihapus.');
        }
        $this->redirect('user/saved');
    }

    public function favorites(): void
    {
        $this->view('user/favorites', [
            'title' => 'Layanan Favorit',
            'services' => FavoriteService::byUser($this->userId()),
        ], 'user');
    }

    public function favoriteToggle(): void
    {
        Csrf::validate();
        $serviceId = (int) Request::post('service_id', 0);
        if ($serviceId > 0) {
            $added = FavoriteService::toggle($this->userId(), $serviceId);
            Session::flash('success', $added ? 'Layanan ditambahkan ke favorit.' : 'Layanan dihapus dari favorit.');
        }
        $back = (string) Request::post('back', 'services');
        $this->redirect(in_array($back, ['services', 'user/favorites'], true) ? $back : 'services');
    }

    public function profile(): void
    {
        $this->view('user/profile', [
            'title' => 'Profil & Pengaturan',
            'profile' => Auth::user(),
        ], 'user');
    }

    public function profileStore(): void
    {
        Csrf::validate();
        $userId = $this->userId();
        $data = [
            'name' => Request::input('name'),
            'phone' => Request::input('phone'),
        ];
        $errors = Validator::validate($data, ['name' => 'required|min:3|max:100']);
        if ($errors !== []) {
            Session::flash('error', reset($errors));
            $this->redirect('user/profile');
        }

        User::update($userId, $data);

        $password = (string) Request::post('password', '');
        if ($password !== '') {
            $passwordErrors = Validator::validate([
                'password' => $password,
                'password_confirmation' => (string) Request::post('password_confirmation', ''),
            ], ['password' => 'min:6', 'password_confirmation' => 'same:password']);
            if ($passwordErrors !== []) {
                Session::flash('error', reset($passwordErrors));
                $this->redirect('user/profile');
            }
            User::updatePassword($userId, $password);
        }

        Session::flash('success', 'Profil berhasil diperbarui.');
        $this->redirect('user/profile');
    }
}
