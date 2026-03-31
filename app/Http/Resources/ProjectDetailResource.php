<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rawPassword = $this->resource->getRawOriginal('password');
        $hasPassword = $rawPassword !== null && $rawPassword !== '';

        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'type' => $this->type?->value ?? $this->type,
            'title' => $this->title,
            'username' => $this->username,
            'password_set' => $hasPassword,
            'url' => $this->url,
            'notes_present' => filled($this->resource->getRawOriginal('notes')),
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
