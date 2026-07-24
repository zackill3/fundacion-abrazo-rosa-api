<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InstitutionalInformation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstitutionalInformationController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'institutional_information' => $this->payload(
                InstitutionalInformation::query()->first()
            ),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'data_processing_policy' => ['required', 'string', 'max:100000'],
        ]);

        $information = InstitutionalInformation::query()->first()
            ?? new InstitutionalInformation();

        $information->fill($data);
        $information->updated_by = $request->user()->id;
        $information->save();

        return response()->json([
            'institutional_information' => $this->payload($information->fresh()),
        ]);
    }

    /**
     * @return array{data_processing_policy: string|null, updated_at: string|null}
     */
    private function payload(?InstitutionalInformation $information): array
    {
        return [
            'data_processing_policy' => $information?->data_processing_policy,
            'updated_at' => $information?->updated_at?->toIso8601String(),
        ];
    }
}
