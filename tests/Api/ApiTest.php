<?php

use PHPUnit\Framework\TestCase;

// Testes de API: chamam as rotas DE VERDADE pela rede, com a API e o banco rodando.
// Antes de rodar: docker compose up -d
// O endereço da API vem da variável de ambiente API_URL (padrão: http://localhost:8080).
class ApiTest extends TestCase
{
    // Faz uma requisição HTTP e devolve [status HTTP, corpo da resposta convertido de JSON]
    private function requisitar(string $metodo, string $rota, ?array $corpo = null, ?string $token = null): array
    {
        $base = getenv('API_URL') ?: 'http://localhost:8080';

        $cabecalhos = ['Content-Type: application/json'];
        if ($token !== null) {
            $cabecalhos[] = "Authorization: Bearer {$token}";
        }

        $contexto = stream_context_create(['http' => [
            'method' => $metodo,
            'header' => implode("\r\n", $cabecalhos),
            'content' => $corpo !== null ? json_encode($corpo) : '',
            'ignore_errors' => true, // 4xx e 5xx não são erro do PHP: queremos ler a resposta
            'timeout' => 10,
        ]]);

        $resposta = @file_get_contents($base . $rota, false, $contexto);
        if ($resposta === false) {
            $this->fail("A API não respondeu em {$base}. Ela está rodando? (docker compose up -d)");
        }

        // A primeira linha dos cabeçalhos da resposta é algo como "HTTP/1.1 200 OK"
        $cabecalhosResposta = function_exists('http_get_last_response_headers')
            ? http_get_last_response_headers()
            : $http_response_header;
        preg_match('#HTTP/\S+\s+(\d{3})#', $cabecalhosResposta[0], $partes);

        return [(int) $partes[1], json_decode($resposta, true)];
    }

    // Faz login com o usuário de teste e devolve o token
    private function fazerLogin(): string
    {
        [$status, $corpo] = $this->requisitar('POST', '/login', [
            'email' => 'admin@petcare.com',
            'senha' => 'petcare123',
        ]);
        $this->assertSame(200, $status, 'O login de teste deveria funcionar');

        return $corpo['token'];
    }

    // ---------- Monitoramento ----------

    public function testHealthInformaQueApiEBancoEstaoOk(): void
    {
        [$status, $corpo] = $this->requisitar('GET', '/health');

        $this->assertSame(200, $status);
        $this->assertSame('ok', $corpo['status']);
        $this->assertSame('ok', $corpo['banco']);
        $this->assertArrayHasKey('versao', $corpo);
    }

    // ---------- Consultas públicas ----------

    public function testListaTutoresSemPrecisarDeToken(): void
    {
        [$status, $corpo] = $this->requisitar('GET', '/tutores');

        $this->assertSame(200, $status);
        $this->assertArrayHasKey('tutores', $corpo);
        $this->assertGreaterThan(0, $corpo['total']);
    }

    // ---------- Autenticação ----------

    public function testLoginComSenhaCorretaDevolveToken(): void
    {
        [$status, $corpo] = $this->requisitar('POST', '/login', [
            'email' => 'admin@petcare.com',
            'senha' => 'petcare123',
        ]);

        $this->assertSame(200, $status);
        $this->assertSame(64, strlen($corpo['token'])); // token de 64 caracteres
    }

    public function testLoginComSenhaErradaRetorna401(): void
    {
        [$status, $corpo] = $this->requisitar('POST', '/login', [
            'email' => 'admin@petcare.com',
            'senha' => 'senha-errada',
        ]);

        $this->assertSame(401, $status);
        $this->assertSame('E-mail ou senha inválidos', $corpo['detail']);
    }

    public function testCadastrarTutorSemTokenRetorna401(): void
    {
        [$status, $corpo] = $this->requisitar('POST', '/tutores', [
            'nome' => 'Sem Token',
            'telefone' => '(11) 90000-0000',
            'email' => 'sem.token@email.com',
        ]);

        $this->assertSame(401, $status);
        $this->assertSame('Token não informado', $corpo['detail']);
    }

    // ---------- Validação ----------

    public function testCadastrarPetComDadosInvalidosRetorna422(): void
    {
        $token = $this->fazerLogin();

        [$status, $corpo] = $this->requisitar('POST', '/pets', ['nome' => 'X'], $token);

        $this->assertSame(422, $status);
        $this->assertIsArray($corpo['detail']);   // no 422, o detail é uma LISTA de erros
        $this->assertNotEmpty($corpo['detail']);
    }

    // ---------- Rotas ----------

    public function testRotaInexistenteRetorna404(): void
    {
        [$status, $corpo] = $this->requisitar('GET', '/rota-que-nao-existe');

        $this->assertSame(404, $status);
        $this->assertSame('Rota não encontrada', $corpo['detail']);
    }
}