<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../funcoes.php';
require_once __DIR__ . '/../../Tutor.php';

class ValidacoesTest extends TestCase
{
    private function petValido(): array
    {
        return [
            'nome' => 'Rex',
            'especie' => 'cachorro',
            'raca' => 'Labrador',
            'data_nascimento' => '2019-03-15',
            'peso_kg' => 32.5,
            'tutor_id' => 2,
        ];
    }

    private function tutorQueExiste(): Tutor
    {
        $tutor = $this->createStub(Tutor::class);
        $tutor->method('buscarPorId')->willReturn([
            'id' => 2,
            'nome' => 'Ana Souza'
        ]);

        return $tutor;
    }

    // ---------- Login ----------

    public function testAceitaLoginComEmailESenha(): void
    {
        $erros = validarLogin([
            'email' => 'admin@petcare.com',
            'senha' => 'petcare123'
        ]);

        $this->assertSame([], $erros);
    }

    public function testRejeitaLoginSemEmailESemSenha(): void
    {
        $erros = validarLogin([]);

        $this->assertCount(2, $erros);
        $this->assertContains('email é obrigatório', $erros);
        $this->assertContains('senha é obrigatória', $erros);
    }

    // ---------- Tutor ----------

    public function testAceitaTutorValido(): void
    {
        $erros = validarTutor([
            'nome' => 'Ana Souza',
            'telefone' => '(11) 98888-1111',
            'email' => 'ana.souza@email.com',
        ]);

        $this->assertSame([], $erros);
    }

    public function testRejeitaTutorComEmailInvalido(): void
    {
        $erros = validarTutor([
            'nome' => 'Ana Souza',
            'telefone' => '(11) 98888-1111',
            'email' => 'isso-nao-e-um-email',
        ]);

        $this->assertContains(
            'email é obrigatório e deve ser um e-mail válido',
            $erros
        );
    }

    // ---------- Pet ----------

    public function testAceitaPetValido(): void
    {
        $erros = validarPet(
            $this->petValido(),
            $this->tutorQueExiste()
        );

        $this->assertSame([], $erros);
    }

    public function testRejeitaPetComEspecieInvalida(): void
    {
        $pet = $this->petValido();
        $pet['especie'] = 'dinossauro';

        $erros = validarPet($pet, $this->tutorQueExiste());

        $this->assertContains(
            'especie deve ser uma destas: cachorro, gato, ave, roedor, reptil, outro',
            $erros
        );
    }

    // Novo teste: verifica se a espécie reptil é aceita
    public function testAceitaPetDaEspecieReptil(): void
    {
        $pet = $this->petValido();
        $pet['especie'] = 'reptil';

        $erros = validarPet($pet, $this->tutorQueExiste());

        $this->assertSame([], $erros);
    }

    public function testRejeitaPetComPesoAcimaDe200Kg(): void
    {
        $pet = $this->petValido();
        $pet['peso_kg'] = 250;

        $erros = validarPet($pet, $this->tutorQueExiste());

        $this->assertContains(
            'peso_kg deve ser maior que 0 e no máximo 200',
            $erros
        );
    }

    public function testRejeitaPetComDataDeNascimentoNoFuturo(): void
    {
        $pet = $this->petValido();
        $pet['data_nascimento'] = '2099-01-01';

        $erros = validarPet($pet, $this->tutorQueExiste());

        $this->assertContains(
            'data_nascimento não pode ser uma data futura',
            $erros
        );
    }

    public function testMontarPetLimpaEspacosETransformaRacaVaziaEmNull(): void
    {
        $pet = $this->petValido();
        $pet['nome'] = '  Rex  ';
        $pet['raca'] = '';

        $montado = montarPet($pet);

        $this->assertSame('Rex', $montado['nome']);
        $this->assertNull($montado['raca']);
    }
}