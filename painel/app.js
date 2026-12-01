// =============================================================
// Painel PetCare - conversa com a API usando fetch()
// A API fica uma pasta acima: /petcare/painel -> /petcare
// =============================================================

const API = '..';

// O token do login fica guardado na aba do navegador (some ao fechar a aba)
let token = sessionStorage.getItem('token');
let expiraEm = sessionStorage.getItem('expira_em');


// ---------- Função que faz as requisições para a API ----------

// metodo: GET, POST, PUT ou DELETE | rota: ex. '/tutores/2' | dados: objeto para enviar em JSON
async function chamarApi(metodo, rota, dados = null) {
    const opcoes = { method: metodo, headers: {} };

    if (dados !== null) {
        opcoes.headers['Content-Type'] = 'application/json';
        opcoes.body = JSON.stringify(dados);   // objeto -> texto JSON
    }
    if (token) {
        opcoes.headers['Authorization'] = 'Bearer ' + token;
    }

    const resposta = await fetch(API + rota, opcoes);

    // 204 não tem corpo; nos outros casos lemos o JSON da resposta
    let corpo = null;
    if (resposta.status !== 204) {
        corpo = await resposta.json();
    }

    // Token vencido ou apagado: limpa o login da tela
    if (resposta.status === 401 && rota !== '/login') {
        esquecerLogin();
    }

    return { status: resposta.status, corpo: corpo };
}


// ---------- Mensagens na tela ----------

function mostrarMensagem(status, texto, detalhe = null) {
    const caixa = document.getElementById('mensagem');
    caixa.className = 'mensagem ' + (status < 400 ? 'sucesso' : 'erro');
    caixa.textContent = 'HTTP ' + status + ' · ' + texto;

    // No 422 a API manda uma lista de erros; mostramos um item por linha
    if (Array.isArray(detalhe)) {
        const lista = document.createElement('ul');
        for (const erro of detalhe) {
            const item = document.createElement('li');
            item.textContent = erro;
            lista.appendChild(item);
        }
        caixa.appendChild(lista);
    } else if (detalhe) {
        caixa.textContent += ': ' + detalhe;
    }
}

// Mostra o erro que veio da API no formato {"detail": ...}
function mostrarErro(resposta) {
    mostrarMensagem(resposta.status, 'Erro', resposta.corpo ? resposta.corpo.detail : '');
}


// ---------- Login e logout ----------

function atualizarTelaLogin() {
    const logado = token !== null;
    document.getElementById('form-login').classList.toggle('escondido', logado);
    document.getElementById('logado').classList.toggle('escondido', !logado);
    if (logado) {
        document.getElementById('expira-em').textContent = expiraEm;
        document.getElementById('token-texto').textContent = token;
    }
}

function esquecerLogin() {
    token = null;
    expiraEm = null;
    sessionStorage.removeItem('token');
    sessionStorage.removeItem('expira_em');
    atualizarTelaLogin();
}

document.getElementById('form-login').addEventListener('submit', async function (evento) {
    evento.preventDefault();   // não deixa o formulário recarregar a página

    const resposta = await chamarApi('POST', '/login', {
        email: document.getElementById('login-email').value,
        senha: document.getElementById('login-senha').value,
    });

    if (resposta.status === 200) {
        token = resposta.corpo.token;
        expiraEm = resposta.corpo.expira_em;
        sessionStorage.setItem('token', token);
        sessionStorage.setItem('expira_em', expiraEm);
        atualizarTelaLogin();
        mostrarMensagem(200, 'Login feito com sucesso');
    } else {
        mostrarErro(resposta);
    }
});

document.getElementById('botao-logout').addEventListener('click', async function () {
    const resposta = await chamarApi('POST', '/logout');
    esquecerLogin();
    if (resposta.status === 204) {
        mostrarMensagem(204, 'Logout feito: o token foi apagado do banco');
    } else {
        mostrarErro(resposta);
    }
});


// ---------- Ajudantes para montar as tabelas ----------

// Cria uma célula com texto (textContent evita que um nome com <tags> vire HTML)
function celula(texto) {
    const td = document.createElement('td');
    td.textContent = (texto === null || texto === undefined) ? '—' : texto;
    return td;
}

function botao(texto, classe, aoClicar) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = texto;
    b.className = 'pequeno ' + classe;
    b.addEventListener('click', aoClicar);
    return b;
}

// Converte "2019-03-15" em "15/03/2019" só para exibir
function dataBr(data) {
    const [ano, mes, dia] = data.split('-');
    return dia + '/' + mes + '/' + ano;
}


// ======================= TUTORES =======================

async function carregarTutores() {
    const resposta = await chamarApi('GET', '/tutores');
    if (resposta.status !== 200) {
        mostrarErro(resposta);   // ex.: 500 se o MySQL estiver desligado
        return;
    }
    const tabela = document.getElementById('tabela-tutores');
    tabela.innerHTML = '';

    for (const tutor of resposta.corpo.tutores) {
        const linha = document.createElement('tr');
        linha.appendChild(celula(tutor.id));
        linha.appendChild(celula(tutor.nome));
        linha.appendChild(celula(tutor.telefone));
        linha.appendChild(celula(tutor.email));

        const acoes = document.createElement('td');
        acoes.appendChild(botao('Editar', '', () => editarTutor(tutor)));
        acoes.appendChild(botao('Excluir', 'perigo', () => excluirTutor(tutor)));
        acoes.appendChild(botao('Ver pets', 'secundario', () => verPetsDoTutor(tutor)));
        linha.appendChild(acoes);

        tabela.appendChild(linha);
    }
    document.getElementById('total-tutores').textContent = 'Total: ' + resposta.corpo.total + ' tutor(es)';

    // A lista de tutores também alimenta o <select> do formulário de pets
    const select = document.getElementById('pet-tutor');
    const escolhido = select.value;
    select.innerHTML = '<option value="">-- escolha --</option>';
    for (const tutor of resposta.corpo.tutores) {
        const opcao = document.createElement('option');
        opcao.value = tutor.id;
        opcao.textContent = tutor.id + ' - ' + tutor.nome;
        select.appendChild(opcao);
    }
    select.value = escolhido;
}

// Coloca os dados do tutor no formulário; o "Salvar" passa a fazer PUT
function editarTutor(tutor) {
    document.getElementById('tutor-id').value = tutor.id;
    document.getElementById('tutor-nome').value = tutor.nome;
    document.getElementById('tutor-telefone').value = tutor.telefone;
    document.getElementById('tutor-email').value = tutor.email;
    document.getElementById('titulo-form-tutor').textContent = 'Editando o tutor ' + tutor.id;
    document.getElementById('tutor-nome').focus();
}

function limparFormTutor() {
    document.getElementById('form-tutor').reset();
    document.getElementById('tutor-id').value = '';
    document.getElementById('titulo-form-tutor').textContent = 'Novo tutor';
}

document.getElementById('cancelar-tutor').addEventListener('click', limparFormTutor);

document.getElementById('form-tutor').addEventListener('submit', async function (evento) {
    evento.preventDefault();

    const id = document.getElementById('tutor-id').value;
    const dados = {
        nome: document.getElementById('tutor-nome').value,
        telefone: document.getElementById('tutor-telefone').value,
        email: document.getElementById('tutor-email').value,
    };

    // Sem id: cadastro novo (POST). Com id: alteração (PUT).
    let resposta;
    if (id === '') {
        resposta = await chamarApi('POST', '/tutores', dados);
    } else {
        resposta = await chamarApi('PUT', '/tutores/' + id, dados);
    }

    if (resposta.status === 201) {
        mostrarMensagem(201, 'Tutor cadastrado com o id ' + resposta.corpo.id);
    } else if (resposta.status === 200) {
        mostrarMensagem(200, 'Tutor ' + id + ' alterado');
    } else {
        mostrarErro(resposta);
        return;   // deixa os dados no formulário para corrigir
    }

    limparFormTutor();
    await carregarTutores();
    await carregarPets();   // o nome do tutor aparece na tabela de pets
});

async function excluirTutor(tutor) {
    if (!confirm('Excluir o tutor "' + tutor.nome + '"?')) {
        return;
    }
    const resposta = await chamarApi('DELETE', '/tutores/' + tutor.id);
    if (resposta.status === 204) {
        mostrarMensagem(204, 'Tutor "' + tutor.nome + '" excluído');
        await carregarTutores();
    } else {
        mostrarErro(resposta);   // ex.: 409 se o tutor ainda tem pets
    }
}

// Usa a rota GET /tutores/{id}/pets e mostra o resultado na mensagem
async function verPetsDoTutor(tutor) {
    const resposta = await chamarApi('GET', '/tutores/' + tutor.id + '/pets');
    if (resposta.status !== 200) {
        mostrarErro(resposta);
        return;
    }
    const nomes = resposta.corpo.pets.map(p => p.nome + ' (' + p.especie + ')');
    const texto = nomes.length > 0 ? nomes.join(', ') : 'nenhum pet';
    mostrarMensagem(200, 'Pets de ' + tutor.nome + ' (' + resposta.corpo.total + ')', texto);
}


// ========================= PETS =========================

async function carregarPets() {
    // Se o filtro tiver uma espécie, usa a rota com ?especie=
    const especie = document.getElementById('filtro-especie').value;
    let rota = '/pets';
    if (especie !== '') {
        rota += '?especie=' + encodeURIComponent(especie);
    }

    const resposta = await chamarApi('GET', rota);
    if (resposta.status !== 200) {
        mostrarErro(resposta);
        return;
    }
    const tabela = document.getElementById('tabela-pets');
    tabela.innerHTML = '';

    for (const pet of resposta.corpo.pets) {
        const linha = document.createElement('tr');
        linha.appendChild(celula(pet.id));
        linha.appendChild(celula(pet.nome));
        linha.appendChild(celula(pet.especie));
        linha.appendChild(celula(pet.raca));
        linha.appendChild(celula(dataBr(pet.data_nascimento)));
        linha.appendChild(celula(pet.peso_kg));
        linha.appendChild(celula(pet.tutor_nome));   // veio do JOIN

        const acoes = document.createElement('td');
        acoes.appendChild(botao('Editar', '', () => editarPet(pet)));
        acoes.appendChild(botao('Excluir', 'perigo', () => excluirPet(pet)));
        linha.appendChild(acoes);

        tabela.appendChild(linha);
    }
    document.getElementById('total-pets').textContent = 'Total: ' + resposta.corpo.total + ' pet(s)';
}

document.getElementById('filtro-especie').addEventListener('change', carregarPets);

function editarPet(pet) {
    document.getElementById('pet-id').value = pet.id;
    document.getElementById('pet-nome').value = pet.nome;
    document.getElementById('pet-especie').value = pet.especie;
    document.getElementById('pet-raca').value = pet.raca ?? '';
    document.getElementById('pet-data').value = pet.data_nascimento;
    document.getElementById('pet-peso').value = pet.peso_kg;
    document.getElementById('pet-tutor').value = pet.tutor_id;
    document.getElementById('titulo-form-pet').textContent = 'Editando o pet ' + pet.id;
    document.getElementById('pet-nome').focus();
}

function limparFormPet() {
    document.getElementById('form-pet').reset();
    document.getElementById('pet-id').value = '';
    document.getElementById('titulo-form-pet').textContent = 'Novo pet';
}

document.getElementById('cancelar-pet').addEventListener('click', limparFormPet);

document.getElementById('form-pet').addEventListener('submit', async function (evento) {
    evento.preventDefault();

    const id = document.getElementById('pet-id').value;
    const raca = document.getElementById('pet-raca').value;
    const peso = document.getElementById('pet-peso').value;
    const tutor = document.getElementById('pet-tutor').value;

    // Campos vazios vão como null, para a API devolver o erro de validação certo
    const dados = {
        nome: document.getElementById('pet-nome').value,
        especie: document.getElementById('pet-especie').value,
        raca: raca === '' ? null : raca,
        data_nascimento: document.getElementById('pet-data').value,
        peso_kg: peso === '' ? null : Number(peso),
        tutor_id: tutor === '' ? null : Number(tutor),
    };

    let resposta;
    if (id === '') {
        resposta = await chamarApi('POST', '/pets', dados);
    } else {
        resposta = await chamarApi('PUT', '/pets/' + id, dados);
    }

    if (resposta.status === 201) {
        mostrarMensagem(201, 'Pet cadastrado com o id ' + resposta.corpo.id);
    } else if (resposta.status === 200) {
        mostrarMensagem(200, 'Pet ' + id + ' alterado');
    } else {
        mostrarErro(resposta);
        return;
    }

    limparFormPet();
    await carregarPets();
});

async function excluirPet(pet) {
    if (!confirm('Excluir o pet "' + pet.nome + '"?')) {
        return;
    }
    const resposta = await chamarApi('DELETE', '/pets/' + pet.id);
    if (resposta.status === 204) {
        mostrarMensagem(204, 'Pet "' + pet.nome + '" excluído');
        await carregarPets();
    } else {
        mostrarErro(resposta);
    }
}


// ---------- Ao abrir a página ----------
atualizarTelaLogin();
carregarTutores();
carregarPets();

// ---------- Status da API no topo do painel (versão e banco) ----------
async function mostrarStatusApi() {
    const elemento = document.getElementById('status-api');
    try {
        const resposta = await fetch(API + '/health');
        const dados = await resposta.json();
        elemento.textContent = 'Versão da API: ' + dados.versao + ' · banco: ' + dados.banco;
    } catch (erro) {
        elemento.textContent = 'API fora do ar';
    }
}

mostrarStatusApi();
