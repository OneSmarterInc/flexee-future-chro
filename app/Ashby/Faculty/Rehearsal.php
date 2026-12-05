<?php

namespace App\Ashby\Faculty;

use App\Models\Section;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * An instructor's rehearsal team (RW-D26): a team in the class that holds one staff login, so an instructor can play
 * the sim alone. The login sits in the CHRO seat, which can set every card and confirm. The team is left out of every
 * list of the class's teams, so it never reaches results, the gradebook, the replay or reports. Each instructor has
 * their own, and every year is open to it once the class has a future.
 */
final class Rehearsal
{
    public const SEAT = 'chro';

    /** The instructor's rehearsal team in this class, made on first use. */
    public function start(Section $section, User $user): Team
    {
        if ($section->future === null) {
            throw new RuntimeException('rehearsal_need_future');
        }
        $team = $this->find($section, $user);
        if ($team !== null) {
            return $team;
        }

        return DB::transaction(function () use ($section, $user): Team {
            $team = Team::query()->create(['section_id' => $section->id, 'name' => 'Rehearsal: '.$user->name, 'rehearsal' => true]);
            $team->members()->attach($user->id, ['seat' => self::SEAT]);

            return $team;
        });
    }

    /** Throws the instructor's rehearsal away and starts a new one. */
    public function again(Section $section, User $user): Team
    {
        $team = $this->find($section, $user);
        if ($team !== null) {
            DB::transaction(function () use ($team): void {
                $team->members()->detach();
                $team->years()->delete();
                $team->messages()->delete();
                $team->delete();
            });
        }

        return $this->start($section, $user);
    }

    public function find(Section $section, User $user): ?Team
    {
        return $section->rehearsalTeams()->whereHas('members', fn ($q) => $q->where('users.id', $user->id))->first();
    }
}
