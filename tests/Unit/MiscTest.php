<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use App\Core\ValidationException;
use App\Services\Migrator;
use App\Services\NumberToWords;
use App\Services\Permissions;
use PHPUnit\Framework\TestCase;

final class MiscTest extends TestCase
{
    public function testAmountInWords(): void
    {
        $this->assertSame('Zero Rupees Only', NumberToWords::rupees('0'));
        $this->assertSame('One Lakh Rupees Only', NumberToWords::rupees('100000'));
        $this->assertSame('Twelve Crore Thirty Four Lakh Fifty Six Thousand Seven Hundred Eighty Nine Rupees and Five Paise Only',
            NumberToWords::rupees('123456789.05'));
        $this->assertSame('One Thousand Crore Rupees Only', NumberToWords::rupees('10000000000'));
    }

    public function testValidatorPasswordPolicy(): void
    {
        $this->assertNotNull(Validator::passwordStrength('short'));
        $this->assertNotNull(Validator::passwordStrength('alllowercaseletters'));
        $this->assertNull(Validator::passwordStrength('Str0ng-Passw0rd'));
    }

    public function testValidatorRejects(): void
    {
        $this->expectException(ValidationException::class);
        Validator::validate(['email' => 'not-an-email'], ['email' => 'required|email']);
    }

    public function testValidatorCleans(): void
    {
        $out = Validator::validate(['name' => '  Acme  ', 'extra' => 'x'], ['name' => 'required|max:10']);
        $this->assertSame(['name' => 'Acme'], $out);
    }

    public function testSqlSplitter(): void
    {
        $sql = "-- comment\nCREATE TABLE a (x INT); /* block; */ INSERT INTO a VALUES ('semi;colon'), (\"q\\\"x;\");\n# hash comment\nSELECT 1";
        $parts = Migrator::splitStatements($sql);
        $this->assertCount(3, $parts);
        $this->assertSame("INSERT INTO a VALUES ('semi;colon'), (\"q\\\"x;\")", $parts[1]);
    }

    public function testPermissionExpansion(): void
    {
        $all = Permissions::all();
        $this->assertArrayHasKey('calculator.use', $all);
        $this->assertSame(['calculator.use', 'calculator.history', 'calculator.history_delete'], Permissions::expand(['calculator.*']));
        $this->assertSame(count($all), count(Permissions::expand('*')));
    }
}
