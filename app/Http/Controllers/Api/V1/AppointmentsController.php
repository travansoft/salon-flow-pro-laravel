<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ResolveClientForBooking;
use App\Exceptions\StaffUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\CancelAppointmentRequest;
use App\Http\Requests\Appointments\RescheduleAppointmentRequest;
use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Http\Resources\Api\V1\AppointmentResource;
use App\Http\Resources\Api\V1\TimeSlotResource;
use App\Models\Appointment;
use App\Models\StaffProfile;
use App\Repositories\Contracts\AppointmentRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Repositories\Contracts\TimeSlotRepositoryInterface;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class AppointmentsController extends Controller
{
    public function __construct(
        private AppointmentRepositoryInterface $appointmentRepository,
        private AppointmentService $appointmentService,
        private ServiceRepositoryInterface $serviceRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private TimeSlotRepositoryInterface $timeSlotRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $date = Carbon::parse($request->query('date', now()->toDateString()));
        $appointments = $this->appointmentRepository->getForDate($date);

        return response()->json([
            'data' => AppointmentResource::collection($appointments)->resolve(),
            'meta' => ['date' => $date->toDateString(), 'total' => $appointments->count()],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        $services = $this->serviceRepository->getActive();
        $staff = $this->staffProfileRepository->getActive()->load('services:id');

        return response()->json([
            'services' => $services->map(fn ($service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => (int) $service->duration_minutes,
                'price' => (float) $service->price,
                'category' => $service->category?->name,
            ])->values(),
            'staff' => $staff->map(fn (StaffProfile $staffMember): array => [
                'id' => $staffMember->id,
                'name' => $staffMember->name,
                'service_ids' => $staffMember->services->pluck('id')->values(),
            ])->values(),
            'time_slots' => TimeSlotResource::collection($this->timeSlotRepository->getActive())->resolve(),
        ]);
    }

    public function store(StoreAppointmentRequest $request, ResolveClientForBooking $resolveClient): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        $data = $request->validated();

        $client = $resolveClient->handle(
            $data['client_id'] ?? null,
            $data['client_name'] ?? null,
            $data['client_phone'] ?? null,
        );

        try {
            $appointment = $this->appointmentService->book(
                $client->id,
                Carbon::parse($data['start_at']),
                $data['services'],
                $data['notes'] ?? null,
                isset($data['end_at']) ? Carbon::parse($data['end_at']) : null,
            );
        } catch (StaffUnavailableException|InvalidArgumentException $exception) {
            return $this->unprocessable('services', $exception->getMessage());
        }

        return (new AppointmentResource($this->withDetails($appointment)))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $subdomain, int $appointmentId): AppointmentResource
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        $appointment = $this->findOrFail($appointmentId);

        return new AppointmentResource($this->withDetails($appointment));
    }

    public function reschedule(RescheduleAppointmentRequest $request, string $subdomain, int $appointmentId): JsonResponse|AppointmentResource
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $appointment = $this->findOrFail($appointmentId);

        $data = $request->validated();

        try {
            $this->appointmentService->reschedule(
                $appointment,
                Carbon::parse($data['start_at']),
                $data['reason'] ?? null,
                $request->user()->id,
            );
        } catch (StaffUnavailableException $exception) {
            return $this->unprocessable('start_at', $exception->getMessage());
        }

        return new AppointmentResource($this->withDetails($appointment));
    }

    public function cancel(CancelAppointmentRequest $request, string $subdomain, int $appointmentId): AppointmentResource
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $appointment = $this->findOrFail($appointmentId);

        $this->appointmentService->cancel($appointment, $request->validated()['reason'], $request->user()->id);

        return new AppointmentResource($this->withDetails($appointment));
    }

    public function noShow(Request $request, string $subdomain, int $appointmentId): AppointmentResource
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $appointment = $this->findOrFail($appointmentId);

        $this->appointmentService->markNoShow($appointment, $request->user()->id);

        return new AppointmentResource($this->withDetails($appointment));
    }

    private function findOrFail(int $appointmentId): Appointment
    {
        return $this->appointmentRepository->findById($appointmentId) ?? abort(404);
    }

    private function withDetails(Appointment $appointment): Appointment
    {
        return $appointment->refresh()->load(['client', 'services', 'staffProfiles']);
    }

    private function unprocessable(string $field, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'errors' => [$field => [$message]],
        ], 422);
    }
}
