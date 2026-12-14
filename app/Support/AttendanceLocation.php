<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttendanceLocation
{
    /** @return array{latitude: float, longitude: float, accuracy: float, captured_at: int, mode: string, branch_id: ?int, distance_meters: ?float, radius_meters: ?int} */
    public function capture(Request $request, User $employee): array
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'between:0,100000'],
            'captured_at' => ['required', 'integer', 'between:'.(now()->timestamp - 120).','.(now()->timestamp + 30)],
        ]);
        $branch = $employee->branch_id ? Branch::find($employee->branch_id) : null;
        $remote = (bool) $employee->remote_attendance_allowed;
        $distance = null;
        if ($branch?->geofence_enabled && ! $remote) {
            if ($branch->latitude === null || $branch->longitude === null) {
                throw ValidationException::withMessages(['location' => 'Your office location is incomplete. Contact your administrator.']);
            }
            $distance = $this->distance((float) $data['latitude'], (float) $data['longitude'], (float) $branch->latitude, (float) $branch->longitude);
            if ((float) $data['accuracy'] > 100 || $distance + (float) $data['accuracy'] > $branch->radius_meters) {
                throw ValidationException::withMessages(['location' => 'Your location could not be confirmed inside the office boundary. Move closer, improve GPS accuracy, or ask your administrator to allow remote attendance.']);
            }
        }

        return ['latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'], 'accuracy' => (float) $data['accuracy'], 'captured_at' => (int) $data['captured_at'], 'mode' => $remote ? 'remote' : ($branch?->geofence_enabled ? 'office' : 'capture_only'), 'branch_id' => $branch?->id, 'distance_meters' => $distance === null ? null : round($distance, 2), 'radius_meters' => $branch?->geofence_enabled ? (int) $branch->radius_meters : null];
    }

    public function distance(float $latitude, float $longitude, float $officeLatitude, float $officeLongitude): float
    {
        $arc = sin(deg2rad($officeLatitude - $latitude) / 2) ** 2 + cos(deg2rad($latitude)) * cos(deg2rad($officeLatitude)) * sin(deg2rad($officeLongitude - $longitude) / 2) ** 2;

        return 6371000 * 2 * asin(sqrt(min(1, max(0, $arc))));
    }
}
