<?php

declare(strict_types=1);

namespace Acme\Engine\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $email
 * @property string $name
 * @property ?string $password
 * @property ?string $external_provider
 * @property ?string $external_id
 */
final class User extends Model implements Authenticatable
{
    use AuthenticatableTrait, HasApiTokens;

    protected $table = 'users';

    protected $fillable = ['email', 'name', 'password', 'external_provider', 'external_id'];

    protected $hidden = ['password'];
}
