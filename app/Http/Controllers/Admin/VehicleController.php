<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAuditService;
use App\Services\ArmadaApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VehicleController extends Controller
{
    protected ArmadaApiClient $api;

    public function __construct(ArmadaApiClient $api)
    {
        $this->api = $api;
    }

    /**
     * Vehicle Fleet Master Data (CRUD + Status + Assignment)
     */
    public function index(Request $request)
    {
        $token = session('armada_access_token');
        $fleetRes = $this->api->getFleetLocations($token);
        $deliveriesRes = $this->api->getDeliveries($token);

        $fleetDrivers = $this->api->extractList($fleetRes, 'drivers');
        $deliveries = $this->api->extractList($deliveriesRes, 'deliveries');

        $backendVehicles = $this->api->collectVehicles($fleetDrivers, $deliveries);
        $drivers = $this->api->collectDrivers($fleetDrivers, $deliveries);

        // Sync backend-discovered vehicles into admin_vehicles table if missing
        $vehiclesById = [];
        if (Schema::hasTable('admin_vehicles')) {
            foreach ($backendVehicles as $bv) {
                $exists = DB::table('admin_vehicles')->where('id', $bv['id'])->exists();
                if (!$exists) {
                    $mappedStatus = strtoupper((string) ($bv['status'] ?? 'AVAILABLE'));
                    if ($mappedStatus === 'ACTIVE') {
                        $mappedStatus = !empty($bv['assignedDriver']) ? 'IN_USE' : 'AVAILABLE';
                    }
                    DB::table('admin_vehicles')->insert([
                        'id' => $bv['id'],
                        'plate_number' => $bv['plateNumber'] ?? '-',
                        'vehicle_type' => $bv['vehicleType'] ?? 'VAN',
                        'capacity_weight_kg' => is_numeric($bv['capacityWeightKg'] ?? null) ? (float) $bv['capacityWeightKg'] : null,
                        'capacity_volume_m3' => is_numeric($bv['capacityVolumeM3'] ?? null) ? (float) $bv['capacityVolumeM3'] : null,
                        'status' => $mappedStatus,
                        'assigned_driver_id' => null,
                        'assigned_driver_name' => $bv['assignedDriver'] ?? null,
                        'notes' => $bv['notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach (DB::table('admin_vehicles')->orderByDesc('updated_at')->get() as $row) {
                $vehiclesById[$row->id] = [
                    'id' => $row->id,
                    'plateNumber' => $row->plate_number,
                    'vehicleType' => $row->vehicle_type,
                    'capacityWeightKg' => $row->capacity_weight_kg,
                    'capacityVolumeM3' => $row->capacity_volume_m3,
                    'status' => strtoupper($row->status),
                    'assignedDriverId' => $row->assigned_driver_id,
                    'assignedDriver' => $row->assigned_driver_name,
                    'notes' => $row->notes,
                ];
            }
        } else {
            foreach ($backendVehicles as $bv) {
                $vehiclesById[$bv['id']] = $bv;
            }
        }

        $vehicles = array_values($vehiclesById);
        $search = strtolower(trim((string) $request->query('search', '')));
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));

        $filtered = array_filter($vehicles, function ($v) use ($search, $statusFilter) {
            $plate = strtolower((string) ($v['plateNumber'] ?? ''));
            $type = strtolower((string) ($v['vehicleType'] ?? ''));
            $driver = strtolower((string) ($v['assignedDriver'] ?? ''));

            $matchesSearch = empty($search)
                || str_contains($plate, $search)
                || str_contains($type, $search)
                || str_contains($driver, $search);

            $matchesStatus = ($statusFilter === 'ALL') || (strtoupper((string) ($v['status'] ?? '')) === $statusFilter);

            return $matchesSearch && $matchesStatus;
        });

        return view('admin.vehicles.index', [
            'vehicles' => array_values($filtered),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalCount' => count($vehicles),
            'drivers' => $drivers,
        ]);
    }

    /**
     * Create new vehicle in master registry
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'plateNumber' => 'required|string|max:30',
            'vehicleType' => 'required|string|max:60',
            'capacityWeightKg' => 'required|numeric|min:1',
            'capacityVolumeM3' => 'nullable|numeric|min:0.1',
            'status' => 'required|in:AVAILABLE,IN_USE,MAINTENANCE,DECOMMISSIONED',
            'assignedDriverId' => 'nullable|string',
            'notes' => 'nullable|string|max:255',
        ]);

        $id = 'vh-' . uniqid();
        $plate = strtoupper(trim($validated['plateNumber']));
        $driverName = $this->resolveDriverName($validated['assignedDriverId'] ?? null);
        $status = $validated['status'];
        if (!empty($validated['assignedDriverId']) && $status === 'AVAILABLE') {
            $status = 'IN_USE';
        }

        $adminUser = session('armada_user', []);

        if (Schema::hasTable('admin_vehicles')) {
            DB::table('admin_vehicles')->insert([
                'id' => $id,
                'plate_number' => $plate,
                'vehicle_type' => $validated['vehicleType'],
                'capacity_weight_kg' => (float) $validated['capacityWeightKg'],
                'capacity_volume_m3' => isset($validated['capacityVolumeM3']) ? (float) $validated['capacityVolumeM3'] : null,
                'status' => $status,
                'assigned_driver_id' => $validated['assignedDriverId'] ?? null,
                'assigned_driver_name' => $driverName,
                'notes' => $validated['notes'] ?? null,
                'updated_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        AdminAuditService::record('VEHICLE_CREATED', 'Vehicle', $id, 'SUCCESS', "Kendaraan {$plate} ({$validated['vehicleType']}) ditambahkan dengan status {$status}.");

        return back()->with('success', "Kendaraan {$plate} berhasil ditambahkan ke data master.");
    }

    /**
     * Update vehicle master data & status
     */
    public function update(string $id, Request $request)
    {
        $validated = $request->validate([
            'plateNumber' => 'required|string|max:30',
            'vehicleType' => 'required|string|max:60',
            'capacityWeightKg' => 'required|numeric|min:1',
            'capacityVolumeM3' => 'nullable|numeric|min:0.1',
            'status' => 'required|in:AVAILABLE,IN_USE,MAINTENANCE,DECOMMISSIONED',
            'notes' => 'nullable|string|max:255',
        ]);

        $plate = strtoupper(trim($validated['plateNumber']));
        $adminUser = session('armada_user', []);

        if (Schema::hasTable('admin_vehicles')) {
            DB::table('admin_vehicles')->where('id', $id)->update([
                'plate_number' => $plate,
                'vehicle_type' => $validated['vehicleType'],
                'capacity_weight_kg' => (float) $validated['capacityWeightKg'],
                'capacity_volume_m3' => isset($validated['capacityVolumeM3']) ? (float) $validated['capacityVolumeM3'] : null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'updated_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                'updated_at' => now(),
            ]);
        }

        AdminAuditService::record('VEHICLE_UPDATED', 'Vehicle', $id, 'SUCCESS', "Data/status kendaraan {$plate} diperbarui menjadi {$validated['status']}.");

        return back()->with('success', "Data kendaraan {$plate} berhasil diperbarui.");
    }

    /**
     * Assign vehicle to an active driver
     */
    public function assign(string $id, Request $request)
    {
        $validated = $request->validate([
            'driverId' => 'nullable|string',
            'driverName' => 'nullable|string|max:120',
        ]);

        $driverId = ($validated['driverId'] ?? null) ?: null;
        $driverName = ($validated['driverName'] ?? null) ?: $this->resolveDriverName($driverId);
        $adminUser = session('armada_user', []);

        if (Schema::hasTable('admin_vehicles')) {
            $vehicle = DB::table('admin_vehicles')->where('id', $id)->first();
            $nextStatus = $driverId ? 'IN_USE' : (($vehicle && $vehicle->status === 'IN_USE') ? 'AVAILABLE' : ($vehicle->status ?? 'AVAILABLE'));

            DB::table('admin_vehicles')->where('id', $id)->update([
                'assigned_driver_id' => $driverId,
                'assigned_driver_name' => $driverName,
                'status' => $nextStatus,
                'updated_by_user_id' => (string) ($adminUser['id'] ?? 'admin'),
                'updated_at' => now(),
            ]);
        }

        $detail = $driverId
            ? "Kendaraan dialokasikan ke driver {$driverName} ({$driverId})."
            : "Alokasi driver pada kendaraan dilepas.";

        AdminAuditService::record('VEHICLE_ASSIGNED', 'Vehicle', $id, 'SUCCESS', $detail);

        return back()->with('success', $driverId ? "Kendaraan berhasil dialokasikan ke {$driverName}." : 'Alokasi driver dilepas.');
    }

    /**
     * Decommission or remove vehicle
     */
    public function destroy(string $id)
    {
        if (Schema::hasTable('admin_vehicles')) {
            $vehicle = DB::table('admin_vehicles')->where('id', $id)->first();
            if ($vehicle && strtoupper($vehicle->status) !== 'DECOMMISSIONED') {
                DB::table('admin_vehicles')->where('id', $id)->update([
                    'status' => 'DECOMMISSIONED',
                    'assigned_driver_id' => null,
                    'assigned_driver_name' => null,
                    'updated_at' => now(),
                ]);
                AdminAuditService::record('VEHICLE_DECOMMISSIONED', 'Vehicle', $id, 'SUCCESS', "Kendaraan {$vehicle->plate_number} dinonaktifkan (DECOMMISSIONED).");
                return back()->with('success', "Kendaraan {$vehicle->plate_number} diubah menjadi DECOMMISSIONED.");
            }

            DB::table('admin_vehicles')->where('id', $id)->delete();
            AdminAuditService::record('VEHICLE_DELETED', 'Vehicle', $id, 'SUCCESS', 'Kendaraan dihapus dari daftar master.');
        }

        return back()->with('success', 'Kendaraan berhasil dihapus.');
    }

    private function resolveDriverName(?string $driverId): ?string
    {
        if (!$driverId) {
            return null;
        }
        $token = session('armada_access_token');
        if (!$token) {
            return $driverId;
        }
        $fleetDrivers = $this->api->extractList($this->api->getFleetLocations($token), 'drivers');
        $deliveries = $this->api->extractList($this->api->getDeliveries($token), 'deliveries');
        foreach ($this->api->collectDrivers($fleetDrivers, $deliveries) as $drv) {
            if (($drv['driverId'] ?? '') === $driverId) {
                return $drv['driverName'] ?? $driverId;
            }
        }
        return $driverId;
    }
}
