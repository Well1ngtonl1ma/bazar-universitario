/**
 * Scripts do Bazar Universitário.
 * Ficam em arquivo separado porque a Content-Security-Policy (index.php)
 * bloqueia JavaScript inline: um <script> injetado por XSS não executaria.
 *
 * Importante: estas checagens são a validação de FRONT-END, um conforto para
 * o usuário (resposta imediata, sem recarregar a página). Elas podem ser
 * burladas, por isso TODAS as regras são repetidas no servidor
 * (Models Usuario, Item e Interesse, e src/Core/Upload.php).
 */
document.addEventListener('DOMContentLoaded', () => {
    const TAMANHO_MAXIMO = 2 * 1024 * 1024; // 2 MB
    const TIPOS_ACEITOS = ['image/jpeg', 'image/png', 'image/webp'];

    // -------------------------------------------------------------
    // Pré-visualização da foto escolhida no formulário de item
    // -------------------------------------------------------------
    const input = document.getElementById('imagem');
    const preview = document.getElementById('preview-imagem');
    const aviso = document.getElementById('aviso-imagem');
    const removerFoto = document.getElementById('remover_imagem');

    if (input && preview) {
        const srcOriginal = preview.getAttribute('src');
        let urlTemporaria = null;

        const mostrarAviso = (mensagem) => {
            if (!aviso) return;
            aviso.textContent = mensagem;
            aviso.classList.toggle('d-none', mensagem === '');
        };

        input.addEventListener('change', () => {
            if (urlTemporaria) {
                URL.revokeObjectURL(urlTemporaria); // libera a memória da prévia anterior
                urlTemporaria = null;
            }

            const arquivo = input.files && input.files[0];
            if (!arquivo) {
                preview.src = srcOriginal;
                mostrarAviso('');
                return;
            }

            if (!TIPOS_ACEITOS.includes(arquivo.type)) {
                mostrarAviso('Formato não permitido. Escolha JPG, PNG ou WEBP.');
                input.value = '';
                preview.src = srcOriginal;
                return;
            }
            if (arquivo.size > TAMANHO_MAXIMO) {
                mostrarAviso('A foto tem ' + (arquivo.size / 1024 / 1024).toFixed(1) + ' MB. O máximo é 2 MB.');
                input.value = '';
                preview.src = srcOriginal;
                return;
            }

            mostrarAviso('');
            urlTemporaria = URL.createObjectURL(arquivo);
            preview.src = urlTemporaria;
            if (removerFoto) removerFoto.checked = false; // escolheu foto nova: não faz sentido remover
        });
    }

    // -------------------------------------------------------------
    // "Confirmar senha" precisa ser igual ao campo indicado em data-igual-a
    // -------------------------------------------------------------
    const conferirIgualdade = (campo) => {
        const original = document.getElementById(campo.dataset.igualA);
        const diferente = original && campo.value !== '' && campo.value !== original.value;
        campo.setCustomValidity(diferente ? 'As senhas não conferem.' : '');
    };
    document.querySelectorAll('[data-igual-a]').forEach((campo) => {
        const original = document.getElementById(campo.dataset.igualA);
        campo.addEventListener('input', () => conferirIgualdade(campo));
        if (original) original.addEventListener('input', () => conferirIgualdade(campo));
    });

    // -------------------------------------------------------------
    // Perfil: a senha atual só é pedida quando o e-mail é alterado
    // -------------------------------------------------------------
    const campoEmail = document.querySelector('[data-email-original]');
    const grupoSenhaEmail = document.getElementById('grupo-senha-email');
    if (campoEmail && grupoSenhaEmail) {
        const senhaEmail = grupoSenhaEmail.querySelector('input');
        const atualizarGrupo = () => {
            const mudou = campoEmail.value.trim().toLowerCase() !== campoEmail.dataset.emailOriginal.toLowerCase();
            grupoSenhaEmail.hidden = !mudou; // atributo nativo: funciona mesmo sem o CSS do Bootstrap
            senhaEmail.required = mudou;
            if (!mudou) senhaEmail.value = '';
        };
        campoEmail.addEventListener('input', atualizarGrupo);
        atualizarGrupo();
    }

    // -------------------------------------------------------------
    // Contador de caracteres (data-contador="id-do-elemento")
    // -------------------------------------------------------------
    document.querySelectorAll('[data-contador]').forEach((campo) => {
        const saida = document.getElementById(campo.dataset.contador);
        if (!saida || !campo.maxLength || campo.maxLength < 0) return;
        const atualizar = () => { saida.textContent = campo.value.length + '/' + campo.maxLength; };
        campo.addEventListener('input', atualizar);
        atualizar();
    });

    // -------------------------------------------------------------
    // Envio de formulários:
    //   1) class="needs-validation": valida no navegador (required, minlength,
    //      type=email...) e mostra as mensagens do Bootstrap antes de enviar
    //   2) data-confirmar="mensagem": pede confirmação em ações irreversíveis
    // -------------------------------------------------------------
    document.querySelectorAll('form.needs-validation, form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (evento) => {
            if (form.classList.contains('needs-validation')) {
                form.querySelectorAll('[data-igual-a]').forEach(conferirIgualdade);
                if (!form.checkValidity()) {
                    evento.preventDefault();
                    evento.stopPropagation();
                    form.classList.add('was-validated');
                    const primeiroInvalido = form.querySelector(':invalid');
                    if (primeiroInvalido) primeiroInvalido.focus();
                    return;
                }
            }
            if (form.dataset.confirmar && !window.confirm(form.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });
});
