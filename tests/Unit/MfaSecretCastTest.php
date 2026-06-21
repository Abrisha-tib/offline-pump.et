<?php

namespace Tests\Unit;

use App\Casts\MfaSecretCast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class MfaSecretCastTest extends TestCase
{
    use RefreshDatabase;

    private MfaSecretCast $cast;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cast = new MfaSecretCast();
    }

    /**
     * Test that plain text secrets are encrypted when set.
     */
    public function test_plain_text_secret_is_encrypted(): void
    {
        $plainSecret = 'JBSWY3DPEHPK3PXP';
        $user = User::factory()->create();

        $encrypted = $this->cast->set($user, 'mfa_secret', $plainSecret, []);

        $this->assertNotNull($encrypted);
        $this->assertNotEquals($plainSecret, $encrypted);
        $this->assertStringStartsWith('eyJpdiI6', $encrypted); // Laravel encryption prefix
    }

    /**
     * Test that encrypted secrets are decrypted when retrieved.
     */
    public function test_encrypted_secret_is_decrypted(): void
    {
        $plainSecret = 'JBSWY3DPEHPK3PXP';
        $encrypted = Crypt::encryptString($plainSecret);
        $user = User::factory()->create();

        $decrypted = $this->cast->get($user, 'mfa_secret', $encrypted, []);

        $this->assertEquals($plainSecret, $decrypted);
    }

    /**
     * Test that already encrypted secrets are not double-encrypted.
     */
    public function test_already_encrypted_secret_is_not_double_encrypted(): void
    {
        $plainSecret = 'JBSWY3DPEHPK3PXP';
        $encrypted = Crypt::encryptString($plainSecret);
        $user = User::factory()->create();

        $result = $this->cast->set($user, 'mfa_secret', $encrypted, []);

        // Should return the same encrypted value, not double-encrypt
        $this->assertEquals($encrypted, $result);
    }

    /**
     * Test that null values are handled correctly.
     */
    public function test_null_values_are_handled(): void
    {
        $user = User::factory()->create();

        $setResult = $this->cast->set($user, 'mfa_secret', null, []);
        $this->assertNull($setResult);

        $getResult = $this->cast->get($user, 'mfa_secret', null, []);
        $this->assertNull($getResult);
    }

    /**
     * Test that empty values are handled correctly.
     */
    public function test_empty_values_are_handled(): void
    {
        $user = User::factory()->create();

        $setResult = $this->cast->set($user, 'mfa_secret', '', []);
        $this->assertNull($setResult);

        $getResult = $this->cast->get($user, 'mfa_secret', '', []);
        $this->assertNull($getResult);
    }

    /**
     * Test that corrupted encrypted values return null instead of crashing.
     */
    public function test_corrupted_encrypted_value_returns_null(): void
    {
        $corrupted = 'corrupted-encrypted-value';
        $user = User::factory()->create();

        $result = $this->cast->get($user, 'mfa_secret', $corrupted, []);

        $this->assertNull($result);
    }

    /**
     * Test integration with User model enableMfa method.
     */
    public function test_user_model_enable_mfa_with_cast(): void
    {
        $plainSecret = 'JBSWY3DPEHPK3PXP';
        $user = User::factory()->create();

        $user->enableMfa($plainSecret);
        $user->refresh();

        // The secret should be stored encrypted in the database
        $this->assertNotNull($user->mfa_secret);
        $this->assertNotEquals($plainSecret, $user->getAttributes()['mfa_secret']);

        // But when accessed via the model, it should be decrypted
        $this->assertEquals($plainSecret, $user->mfa_secret);
    }

    /**
     * Test that MFA verification works with the custom cast.
     */
    public function test_mfa_verification_works_with_custom_cast(): void
    {
        $plainSecret = 'JBSWY3DPEHPK3PXP';
        $user = User::factory()->create();

        $user->enableMfa($plainSecret);
        $user->refresh();

        // Access the secret through the model (should be decrypted)
        $accessedSecret = $user->mfa_secret;

        $this->assertEquals($plainSecret, $accessedSecret);
    }
}
