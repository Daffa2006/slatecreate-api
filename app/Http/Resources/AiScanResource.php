<?php

namespace App\Http\Resources;

use App\Models\AiScan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiScan
 */
class AiScanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'created_by' => $this->created_by,
            'status' => $this->status,
            'model_name' => $this->model_name,
            'result_json' => $this->result_json,
            'created_asset_id' => $this->created_asset_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'creator' => UserResource::make($this->whenLoaded('creator')),
            'created_asset' => AssetResource::make($this->whenLoaded('createdAsset')),
            'media' => MediaResource::collection($this->whenLoaded('media')),
        ];
    }
}
