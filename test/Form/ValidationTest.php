<?php

declare(strict_types=1);

namespace Test\Form;

use App\Domain\Support\Transverse\Entity\Energie;
use Phant\Verification\Form\Validation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;

final class ValidationTest extends TestCase
{
    private const LIBELLE = 'nom';

    private const INVALIDE = 'nom is not valid';

    private const REQUIS = 'nom is required';

    private const METHODES = ['text', 'integer', 'decimal', 'boolean', 'array', 'file'];

    #[DataProvider('textAccepte')]
    public function testTextAccepte(mixed $valeur, string $attendu): void
    {
        $this->verifierAccepte('text', $valeur, $attendu);
    }

    /**
     * @return list<array{mixed, string}>
     */
    public static function textAccepte(): array
    {
        return [
            ['abc', 'abc'],
            ['  abc  ', 'abc'],
        ];
    }

    #[DataProvider('textRefuse')]
    public function testTextRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('text', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function textRefuse(): array
    {
        return [
            [12],
            [1.5],
            [true],
            [['a']],
            [new \stdClass()],
        ];
    }

    #[DataProvider('integerAccepte')]
    public function testIntegerAccepte(mixed $valeur, int $attendu): void
    {
        $this->verifierAccepte('integer', $valeur, $attendu);
    }

    /**
     * @return list<array{mixed, int}>
     */
    public static function integerAccepte(): array
    {
        return [
            [12, 12],
            ['12', 12],
            [' -3 ', -3],
            [' 7 ', 7],
        ];
    }

    #[DataProvider('integerRefuse')]
    public function testIntegerRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('integer', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function integerRefuse(): array
    {
        return [
            ['12.7'],
            ['abc'],
            ['1e3'],
            [12.0],
            ['99999999999999999999'],
            [true],
        ];
    }

    #[DataProvider('decimalAccepte')]
    public function testDecimalAccepte(mixed $valeur, float $attendu): void
    {
        $this->verifierAccepte('decimal', $valeur, $attendu);
    }

    /**
     * @return list<array{mixed, float}>
     */
    public static function decimalAccepte(): array
    {
        return [
            [12, 12.0],
            [1.5, 1.5],
            ['12.5', 12.5],
            ['12,5', 12.5],
            ['-3', -3.0],
            [' 12,5 ', 12.5],
            ['-0,5', -0.5],
            ['.5', 0.5],
            ['-,5', -0.5],
        ];
    }

    #[DataProvider('decimalRefuse')]
    public function testDecimalRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('decimal', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function decimalRefuse(): array
    {
        return [
            ['abc'],
            ['12abc'],
            ['12,5,3'],
            ['1 000'],
            ['1e3'],
            [true],
            [[1]],
        ];
    }

    #[DataProvider('booleanAccepte')]
    public function testBooleanAccepte(mixed $valeur, bool $attendu): void
    {
        $this->verifierAccepte('boolean', $valeur, $attendu);
    }

    /**
     * @return list<array{mixed, bool}>
     */
    public static function booleanAccepte(): array
    {
        return [
            [true, true],
            [false, false],
            [1, true],
            [0, false],
            ['1', true],
            ['0', false],
            ['true', true],
            ['FALSE', false],
            ['on', true],
            ['off', false],
            ['oui', true],
            ['Non', false],
            ['yes', true],
            ['no', false],
        ];
    }

    #[DataProvider('booleanRefuse')]
    public function testBooleanRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('boolean', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function booleanRefuse(): array
    {
        return [
            ['peut-être'],
            [2],
            [1.0],
            [['oui']],
        ];
    }

    /**
     * @param array<mixed> $attendu
     */
    #[DataProvider('arrayAccepte')]
    public function testArrayAccepte(mixed $valeur, array $attendu): void
    {
        $this->verifierAccepte('array', $valeur, $attendu);
    }

    /**
     * @return list<array{mixed, array<mixed>}>
     */
    public static function arrayAccepte(): array
    {
        return [
            [['a' => 1], ['a' => 1]],
            [[1, 2], [1, 2]],
        ];
    }

    #[DataProvider('arrayRefuse')]
    public function testArrayRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('array', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function arrayRefuse(): array
    {
        return [
            ['abc'],
            [12],
        ];
    }

    /**
     * @param array<mixed> $valeur
     */
    #[DataProvider('arrayMaxDepthAccepte')]
    public function testArrayMaxDepthAccepte(array $valeur, int $maxDepth): void
    {
        $validation = new Validation();

        $this->assertSame($valeur, $validation->array($valeur, self::LIBELLE, maxDepth: $maxDepth));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{array<mixed>, int}>
     */
    public static function arrayMaxDepthAccepte(): array
    {
        return [
            [['a', 'b'], 1],
            [['a' => 1, 'b' => 2], 1],
            [['a', ['b', 'c']], 2],
            [['a', ['b', ['c']]], 3],
            [['a', ['b']], 5],
        ];
    }

    /**
     * @param array<mixed> $valeur
     */
    #[DataProvider('arrayMaxDepthRefuse')]
    public function testArrayMaxDepthRefuse(array $valeur, int $maxDepth): void
    {
        $this->assertNull((new Validation())->array($valeur, self::LIBELLE, maxDepth: $maxDepth));

        $validation = new Validation();
        $validation->array($valeur, self::LIBELLE, maxDepth: $maxDepth);
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{array<mixed>, int}>
     */
    public static function arrayMaxDepthRefuse(): array
    {
        return [
            [['a', ['b']], 1],
            [['a' => 1, 'b' => []], 1],
            [['a', ['b', ['c']]], 2],
            [[[[[]]]], 2],
        ];
    }

    public function testArraySansMaxDepthAccepteToutesProfondeurs(): void
    {
        $validation = new Validation();
        $valeur = [[[[['a']]]]];

        $this->assertSame($valeur, $validation->array($valeur, self::LIBELLE));
        $this->assertFalse($validation->hasErrors());
    }

    public function testFileAccepte(): void
    {
        $fichier = $this->fichier(UPLOAD_ERR_OK);

        $this->verifierAccepte('file', $fichier, $fichier);
    }

    #[DataProvider('fileRefuse')]
    public function testFileRefuse(mixed $valeur): void
    {
        $this->verifierRefuse('file', $valeur);
    }

    /**
     * @return list<array{mixed}>
     */
    public static function fileRefuse(): array
    {
        return [
            ['abc'],
            [new \stdClass()],
        ];
    }

    #[DataProvider('valeursVides')]
    public function testVideEtRequis(mixed $valeur): void
    {
        foreach (self::METHODES as $methode) {
            $validation = new Validation();

            $this->assertNull($validation->{$methode}($valeur, self::LIBELLE), $methode);
            $this->assertSame([self::REQUIS], $validation->getErrors()->toArray(), $methode);
        }
    }

    #[DataProvider('valeursVides')]
    public function testVideEtOptionnel(mixed $valeur): void
    {
        foreach (self::METHODES as $methode) {
            $validation = new Validation();

            $this->assertNull($validation->{$methode}($valeur, self::LIBELLE, false), $methode);
            $this->assertFalse($validation->hasErrors(), $methode);
        }
    }

    public function testZeroEtFauxNeSontPasVides(): void
    {
        $validation = new Validation();

        $this->assertSame(0.0, $validation->decimal('0', self::LIBELLE));
        $this->assertSame(0, $validation->integer(0, self::LIBELLE));
        $this->assertFalse($validation->boolean('0', self::LIBELLE));
        $this->assertFalse($validation->boolean(false, self::LIBELLE));
        $this->assertFalse($validation->hasErrors());
    }

    public function testDecimalZeroResteFalsy(): void
    {
        $validation = new Validation();

        $montant = $validation->decimal('0', self::LIBELLE, false);

        $this->assertFalse((bool) $montant);
        $this->assertSame(0.0, $montant);
    }

    public function testFichierSansFichierChoisiEstVide(): void
    {
        $requis = new Validation();
        $this->assertNull($requis->file($this->fichier(UPLOAD_ERR_NO_FILE), self::LIBELLE));
        $this->assertSame([self::REQUIS], $requis->getErrors()->toArray());

        $optionnel = new Validation();
        $this->assertNull($optionnel->file($this->fichier(UPLOAD_ERR_NO_FILE), self::LIBELLE, false));
        $this->assertFalse($optionnel->hasErrors());
    }

    public function testTextRegexAccepte(): void
    {
        $validation = new Validation();

        $this->assertSame('75001', $validation->text(' 75001 ', self::LIBELLE, regex: '/^\d{5}$/'));
        $this->assertFalse($validation->hasErrors());
    }

    public function testTextRegexRefuse(): void
    {
        $validation = new Validation();

        $this->assertNull($validation->text('7500A', self::LIBELLE, regex: '/^\d{5}$/'));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    public function testTextRegexInvalideRefuse(): void
    {
        $validation = new Validation();

        $this->assertNull($validation->text('abc', self::LIBELLE, regex: '/[/'));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    public function testTextRegexVideOptionnel(): void
    {
        $validation = new Validation();

        $this->assertNull($validation->text('', self::LIBELLE, false, regex: '/^\d{5}$/'));
        $this->assertFalse($validation->hasErrors());
    }

    public function testDecimalRemovedChars(): void
    {
        $validation = new Validation();

        $this->assertSame(1234.56, $validation->decimal('1 234,56 €', self::LIBELLE, removedChars: [' ', '€']));
        $this->assertSame(12.5, $validation->decimal('$12.5', self::LIBELLE, removedChars: ['$', '€']));
        $this->assertFalse($validation->hasErrors());
    }

    public function testIntegerRemovedChars(): void
    {
        $validation = new Validation();

        $this->assertSame(1500, $validation->integer('1 500 €', self::LIBELLE, removedChars: [' ', '€']));
        $this->assertFalse($validation->hasErrors());
    }

    public function testRemovedCharsLaisseLesValeursNonTexte(): void
    {
        $validation = new Validation();

        $this->assertSame(12.0, $validation->decimal(12, self::LIBELLE, removedChars: ['€']));
        $this->assertSame(12, $validation->integer(12, self::LIBELLE, removedChars: ['€']));
        $this->assertFalse($validation->hasErrors());
    }

    public function testRemovedCharsResteRefuseSiInvalide(): void
    {
        $validation = new Validation();

        $this->assertNull($validation->decimal('12 € HT', self::LIBELLE, removedChars: [' ', '€']));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    public function testRemovedCharsDevientVide(): void
    {
        $requis = new Validation();
        $this->assertNull($requis->decimal('€', self::LIBELLE, removedChars: ['€']));
        $this->assertNull($requis->integer(' € ', self::LIBELLE, removedChars: ['€']));
        $this->assertSame([self::REQUIS], $requis->getErrors()->toArray());

        $optionnel = new Validation();
        $this->assertNull($optionnel->decimal('€', self::LIBELLE, false, removedChars: ['€']));
        $this->assertNull($optionnel->integer('€', self::LIBELLE, false, removedChars: ['€']));
        $this->assertFalse($optionnel->hasErrors());
    }

    #[DataProvider('bornesAccepte')]
    public function testBornesAccepte(string $methode, mixed $valeur, float|int|null $min, float|int|null $max, float|int $attendu): void
    {
        $validation = new Validation();

        $this->assertSame($attendu, $validation->{$methode}($valeur, self::LIBELLE, min: $min, max: $max));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{string, mixed, null|float|int, null|float|int, float|int}>
     */
    public static function bornesAccepte(): array
    {
        return [
            ['integer', 1, 1, 10, 1],
            ['integer', 10, 1, 10, 10],
            ['integer', '5', 1, null, 5],
            ['integer', -5, null, 0, -5],
            ['decimal', 0.5, 0.5, 1.5, 0.5],
            ['decimal', '1,5', 0.5, 1.5, 1.5],
        ];
    }

    #[DataProvider('bornesRefuse')]
    public function testBornesRefuse(string $methode, mixed $valeur, float|int|null $min, float|int|null $max): void
    {
        $validation = new Validation();

        $this->assertNull($validation->{$methode}($valeur, self::LIBELLE, min: $min, max: $max));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{string, mixed, null|float|int, null|float|int}>
     */
    public static function bornesRefuse(): array
    {
        return [
            ['integer', 0, 1, 10],
            ['integer', 11, 1, 10],
            ['decimal', 0.49, 0.5, null],
            ['decimal', '1,51', null, 1.5],
        ];
    }

    public function testBornesAppliqueesApresRemovedChars(): void
    {
        $validation = new Validation();

        $this->assertSame(500, $validation->integer('500 €', self::LIBELLE, removedChars: [' ', '€'], max: 1000));
        $this->assertFalse($validation->hasErrors());

        $this->assertNull($validation->integer('1 500 €', self::LIBELLE, removedChars: [' ', '€'], max: 1000));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @param array<mixed>      $valeur
     * @param array<int|string> $clesAutorisees
     */
    #[DataProvider('arrayAllowedKeysAccepte')]
    public function testArrayAllowedKeysAccepte(array $valeur, array $clesAutorisees): void
    {
        $validation = new Validation();

        $this->assertSame($valeur, $validation->array($valeur, self::LIBELLE, allowedKeys: $clesAutorisees));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{array<mixed>, array<int|string>}>
     */
    public static function arrayAllowedKeysAccepte(): array
    {
        return [
            [['a' => 1], ['a', 'b']],
            [['a' => 1, 'b' => 2], ['a', 'b']],
        ];
    }

    /**
     * @param array<mixed>      $valeur
     * @param array<int|string> $clesAutorisees
     */
    #[DataProvider('arrayAllowedKeysRefuse')]
    public function testArrayAllowedKeysRefuse(array $valeur, array $clesAutorisees): void
    {
        $validation = new Validation();

        $this->assertNull($validation->array($valeur, self::LIBELLE, allowedKeys: $clesAutorisees));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{array<mixed>, array<int|string>}>
     */
    public static function arrayAllowedKeysRefuse(): array
    {
        return [
            [['a' => 1, 'c' => 3], ['a', 'b']],
            [[1, 2], ['a']],
        ];
    }

    /**
     * @param string[] $extensions
     */
    #[DataProvider('fileAllowedExtensionsAccepte')]
    public function testFileAllowedExtensionsAccepte(string $nom, array $extensions): void
    {
        $validation = new Validation();
        $fichier = $this->fichierAvec($nom, false);

        $this->assertSame($fichier, $validation->file($fichier, self::LIBELLE, allowedExtensions: $extensions));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{string, string[]}>
     */
    public static function fileAllowedExtensionsAccepte(): array
    {
        return [
            ['doc.PDF', ['pdf']],
            ['doc.pdf', ['PDF']],
        ];
    }

    #[DataProvider('fileAllowedExtensionsRefuse')]
    public function testFileAllowedExtensionsRefuse(?string $nom): void
    {
        $validation = new Validation();

        $this->assertNull($validation->file($this->fichierAvec($nom, false), self::LIBELLE, allowedExtensions: ['pdf']));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{null|string}>
     */
    public static function fileAllowedExtensionsRefuse(): array
    {
        return [
            ['virus.exe'],
            ['pdf'],
            [null],
        ];
    }

    public function testFileMaxSizeAccepte(): void
    {
        $validation = new Validation();
        $fichier = $this->fichierAvec(null, true, 100);

        $this->assertSame($fichier, $validation->file($fichier, self::LIBELLE, maxSize: 100));
        $this->assertFalse($validation->hasErrors());
    }

    #[DataProvider('fileMaxSizeRefuse')]
    public function testFileMaxSizeRefuse(?int $taille): void
    {
        $validation = new Validation();

        $this->assertNull($validation->file($this->fichierAvec(null, true, $taille), self::LIBELLE, maxSize: 100));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{null|int}>
     */
    public static function fileMaxSizeRefuse(): array
    {
        return [
            [101],
            [null],
        ];
    }

    #[DataProvider('enumAccepte')]
    public function testEnumAccepte(mixed $valeur, FakeEnum $attendu): void
    {
        $validation = new Validation();

        $this->assertSame($attendu, $validation->enum($valeur, self::LIBELLE, FakeEnum::class));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{mixed, FakeEnum}>
     */
    public static function enumAccepte(): array
    {
        return [
            ['a', FakeEnum::A],
            ['  b  ', FakeEnum::B],
        ];
    }

    #[DataProvider('enumRefuse')]
    public function testEnumRefuse(mixed $valeur): void
    {
        $validation = new Validation();

        $this->assertNull($validation->enum($valeur, self::LIBELLE, FakeEnum::class));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    /**
     * @return list<array{mixed}>
     */
    public static function enumRefuse(): array
    {
        return [
            ['inconnue'],
            ['z'],
            [12],
            [true],
            [['a']],
        ];
    }

    #[DataProvider('valeursVides')]
    public function testEnumVide(mixed $valeur): void
    {
        $validation = new Validation();

        $this->assertNull($validation->enum($valeur, self::LIBELLE, FakeEnum::class));
        $this->assertSame([self::REQUIS], $validation->getErrors()->toArray());

        $validation = new Validation();

        $this->assertNull($validation->enum($valeur, self::LIBELLE, FakeEnum::class, false));
        $this->assertFalse($validation->hasErrors());
    }

    /**
     * @return list<array{mixed}>
     */
    public static function valeursVides(): array
    {
        return [
            [null],
            [''],
            ['   '],
            [[]],
        ];
    }

    public function testErreursCumulees(): void
    {
        $validation = new Validation();

        $validation->integer('abc', 'durée');
        $validation->text(null, 'nom');

        $this->assertSame(
            ['durée is not valid', 'nom is required'],
            $validation->getErrors()->toArray()
        );
        $this->assertSame(
            "durée is not valid\nnom is required",
            (string) $validation
        );
    }

    public function testAddError(): void
    {
        $validation = new Validation();

        $this->assertFalse($validation->hasErrors());

        $validation->addError('  Message  ');

        $this->assertTrue($validation->hasErrors());
        $this->assertSame(['Message'], $validation->getErrors()->toArray());
    }

    private function verifierAccepte(string $methode, mixed $valeur, mixed $attendu): void
    {
        $validation = new Validation();

        $this->assertSame($attendu, $validation->{$methode}($valeur, self::LIBELLE));
        $this->assertFalse($validation->hasErrors());
    }

    private function verifierRefuse(string $methode, mixed $valeur): void
    {
        $validation = new Validation();

        $this->assertNull($validation->{$methode}($valeur, self::LIBELLE));
        $this->assertSame([self::INVALIDE], $validation->getErrors()->toArray());
    }

    private function fichier(int $erreur): MockObject&UploadedFileInterface
    {
        $fichier = $this->createMock(UploadedFileInterface::class);
        $fichier
            ->expects($this->atLeastOnce())
            ->method('getError')
            ->willReturn($erreur)
        ;

        return $fichier;
    }

    private function fichierAvec(?string $nom, bool $tailleLue, ?int $taille = null): UploadedFileInterface
    {
        $fichier = $this->fichier(UPLOAD_ERR_OK);
        $fichier
            ->expects($tailleLue ? $this->never() : $this->once())
            ->method('getClientFilename')
            ->willReturn($nom)
        ;
        $fichier
            ->expects($tailleLue ? $this->atLeastOnce() : $this->never())
            ->method('getSize')
            ->willReturn($taille)
        ;

        return $fichier;
    }
}
