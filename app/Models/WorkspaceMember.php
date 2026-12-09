<?php

namespace App\Models;

use App\Enums\MemberRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Baris pivot di tabel workspace_members: satu user di satu workspace beserta perannya.
 * Dipakai lewat Workspace::members() dan User::workspaces().
 */
class WorkspaceMember extends Pivot
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'workspace_members';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Tabel ini memakai joined_at, bukan created_at/updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Workspace yang diikuti.
     * workspace_members.workspace_id -> workspaces.id
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * User anggota.
     * workspace_members.user_id -> users.id
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
            'joined_at' => 'datetime',
        ];
    }
}
