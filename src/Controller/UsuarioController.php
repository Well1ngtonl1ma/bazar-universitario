<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Upload;
use App\Model\Item;
use App\Model\Usuario;
use InvalidArgumentException;

/**
 * Conta do usuário logado: READ, UPDATE e DELETE de `usuarios`
 * (o CREATE é o cadastro, em AuthController).
 *
 * Segurança:
 *  - todas as ações agem SÓ sobre o usuário da sessão (o ID nunca vem do formulário);
 *  - trocar e-mail, trocar senha e excluir a conta exigem a SENHA ATUAL,
 *    para que uma sessão esquecida aberta não permita tomar a conta.
 */
class UsuarioController extends Controller
{
    /** GET /perfil */
    public function perfil(): void
    {
        $this->exigirLogin();

        $usuario = (new Usuario())->buscarPorId($this->idUsuarioLogado());
        if ($usuario === null) {
            // Conta apagada em outra aba/dispositivo: encerra a sessão órfã
            $this->encerrarSessao();
            $this->flash('warning', 'Sua conta não foi encontrada. Entre novamente.');
            $this->redirect('/login');
        }

        $old = $this->pegarOld();

        $this->render('usuario/perfil', [
            'titulo'       => 'Minha conta',
            'usuario'      => $usuario,
            'old'          => $old + ['nome' => $usuario['nome'], 'email' => $usuario['email']],
            'estatisticas' => Item::estatisticasDoUsuario((int) $usuario['id']),
        ]);
    }

    /** POST /perfil: UPDATE nome e e-mail */
    public function atualizar(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $id         = $this->idUsuarioLogado();
        $nome       = trim((string) ($_POST['nome'] ?? ''));
        $email      = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
        $old        = ['nome' => $nome, 'email' => $email];

        $erros = Usuario::validarDados($nome, $email);
        if ($erros !== []) {
            $this->voltarComErro('/perfil', implode(' ', $erros), $old);
        }

        $model = new Usuario();

        // Mudar o e-mail (que é o login) exige a senha atual
        $emailMudou = $email !== mb_strtolower((string) ($_SESSION['usuario_email'] ?? ''));
        if ($emailMudou && !$model->verificarSenha($id, $senhaAtual)) {
            $this->voltarComErro('/perfil', 'Para alterar o e-mail, informe sua senha atual corretamente.', $old);
        }

        try {
            $model->atualizar($id, $nome, $email);
        } catch (InvalidArgumentException $e) {
            $this->voltarComErro('/perfil', $e->getMessage(), $old);
        }

        // Mantém a sessão em dia (o nome aparece na navbar)
        $_SESSION['usuario_nome']  = $nome;
        $_SESSION['usuario_email'] = $email;

        $this->flash('success', 'Dados atualizados com sucesso.');
        $this->redirect('/perfil');
    }

    /** POST /perfil/senha: UPDATE senha */
    public function alterarSenha(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $id         = $this->idUsuarioLogado();
        $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
        $novaSenha  = (string) ($_POST['nova_senha'] ?? '');
        $confirmar  = (string) ($_POST['confirmar_senha'] ?? '');

        $model = new Usuario();

        if (!$model->verificarSenha($id, $senhaAtual)) {
            $this->voltarComErro('/perfil', 'A senha atual está incorreta.');
        }

        $erros = Usuario::validarNovaSenha($novaSenha, $confirmar);
        if ($novaSenha === $senhaAtual) {
            $erros[] = 'A nova senha deve ser diferente da atual.';
        }
        if ($erros !== []) {
            $this->voltarComErro('/perfil', implode(' ', $erros));
        }

        $model->atualizarSenha($id, $novaSenha);

        // Novo ID de sessão após trocar a senha (invalida um ID que tenha vazado)
        session_regenerate_id(true);

        $this->flash('success', 'Senha alterada com sucesso.');
        $this->redirect('/perfil');
    }

    /** POST /perfil/excluir: DELETE da conta */
    public function excluir(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $id         = $this->idUsuarioLogado();
        $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
        $confirmou  = ($_POST['confirmar_exclusao'] ?? '') === '1';

        $model = new Usuario();

        if (!$confirmou) {
            $this->voltarComErro('/perfil', 'Marque a caixa de confirmação para excluir a conta.');
        }
        if (!$model->verificarSenha($id, $senhaAtual)) {
            $this->voltarComErro('/perfil', 'Senha incorreta. A conta não foi excluída.');
        }

        // 1) Guarda os nomes das fotos ANTES de apagar (depois o CASCADE leva as linhas)
        $fotos = Item::listarImagensDoUsuario($id);

        // 2) Apaga a conta: o banco apaga junto itens e interesses (ON DELETE CASCADE)
        $model->excluir($id);

        // 3) Só então remove as fotos do disco
        $upload = Upload::pastaPadrao();
        foreach ($fotos as $foto) {
            $upload->remover($foto);
        }

        // 4) Encerra a sessão
        $this->encerrarSessao();
        $this->flash('info', 'Sua conta e seus anúncios foram excluídos. Até logo!');
        $this->redirect('/');
    }
}
