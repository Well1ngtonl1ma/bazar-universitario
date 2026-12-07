<?php
/**
 * Minha conta: READ, UPDATE e DELETE do usuário logado.
 * Variáveis: $usuario (id, nome, email, criado_em), $old (nome, email), $estatisticas
 *
 * Todos os formulários: POST + token CSRF + validação no navegador (HTML5)
 * e no servidor (UsuarioController / Model Usuario).
 */

use App\Model\Usuario;
?>
<div class="row justify-content-center">
    <div class="col-xl-10">

        <!-- Cabeçalho -->
        <div class="faixa-azul p-4 mb-4 rounded-4 text-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="h3 fw-bold mb-1"><i class="bi bi-person-gear"></i> Minha conta</h1>
                <p class="mb-0 opacity-75">
                    Membro desde <?= e(date('d/m/Y', strtotime($usuario['criado_em']))) ?>
                    &middot; <?= (int) $estatisticas['total'] ?> anúncio(s)
                    &middot; <?= (int) $estatisticas['interesses_recebidos'] ?> interesse(s) recebido(s)
                </p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-outline-light flex-shrink-0"><i class="bi bi-speedometer2"></i> Meu painel</a>
        </div>

        <div class="row g-4">
            <!-- ===== UPDATE: dados pessoais ===== -->
            <div class="col-lg-6">
                <div class="card card-bazar h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 text-azul mb-3"><i class="bi bi-person-lines-fill"></i> Dados pessoais</h2>

                        <!-- POST /perfil -> UsuarioController@atualizar -->
                        <form action="<?= url('/perfil') ?>" method="post" class="needs-validation" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome completo</label>
                                <input type="text" class="form-control" id="nome" name="nome" required
                                       minlength="<?= (int) Usuario::NOME_MIN ?>" maxlength="<?= (int) Usuario::NOME_MAX ?>"
                                       autocomplete="name" value="<?= e((string) $old['nome']) ?>">
                                <div class="invalid-feedback">Informe seu nome (<?= (int) Usuario::NOME_MIN ?> a <?= (int) Usuario::NOME_MAX ?> caracteres).</div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" class="form-control" id="email" name="email" required
                                       maxlength="<?= (int) Usuario::EMAIL_MAX ?>" autocomplete="email"
                                       value="<?= e((string) $old['email']) ?>"
                                       data-email-original="<?= e($usuario['email']) ?>">
                                <div class="invalid-feedback">Informe um e-mail válido.</div>
                            </div>

                            <!-- Exigida só se o e-mail mudar (o JS mostra/oculta; o servidor confere sempre) -->
                            <div class="mb-3" id="grupo-senha-email">
                                <label for="senha_atual_email" class="form-label">Senha atual <span class="text-muted small">(obrigatória para trocar o e-mail)</span></label>
                                <input type="password" class="form-control" id="senha_atual_email" name="senha_atual"
                                       autocomplete="current-password">
                                <div class="invalid-feedback">Informe sua senha atual para trocar o e-mail.</div>
                            </div>

                            <button type="submit" class="btn btn-bazar">
                                <i class="bi bi-check2"></i> Salvar dados
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ===== UPDATE: senha ===== -->
            <div class="col-lg-6">
                <div class="card card-bazar destaque h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 text-azul mb-3"><i class="bi bi-key"></i> Alterar senha</h2>

                        <!-- POST /perfil/senha -> UsuarioController@alterarSenha -->
                        <form action="<?= url('/perfil/senha') ?>" method="post" class="needs-validation" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="senha_atual" class="form-label">Senha atual</label>
                                <input type="password" class="form-control" id="senha_atual" name="senha_atual" required
                                       autocomplete="current-password">
                                <div class="invalid-feedback">Informe sua senha atual.</div>
                            </div>

                            <div class="mb-3">
                                <label for="nova_senha" class="form-label">Nova senha</label>
                                <input type="password" class="form-control" id="nova_senha" name="nova_senha" required
                                       minlength="<?= (int) Usuario::SENHA_MIN ?>" autocomplete="new-password">
                                <div class="invalid-feedback">Mínimo de <?= (int) Usuario::SENHA_MIN ?> caracteres.</div>
                            </div>

                            <div class="mb-3">
                                <label for="confirmar_nova_senha" class="form-label">Confirmar nova senha</label>
                                <input type="password" class="form-control" id="confirmar_nova_senha" name="confirmar_senha" required
                                       minlength="<?= (int) Usuario::SENHA_MIN ?>" autocomplete="new-password"
                                       data-igual-a="nova_senha">
                                <div class="invalid-feedback">As senhas não conferem.</div>
                            </div>

                            <button type="submit" class="btn btn-ouro">
                                <i class="bi bi-shield-lock"></i> Alterar senha
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ===== DELETE: excluir conta ===== -->
            <div class="col-12">
                <div class="card border-danger">
                    <div class="card-body p-4">
                        <h2 class="h5 text-danger"><i class="bi bi-exclamation-octagon"></i> Excluir conta</h2>
                        <p class="text-muted mb-3">
                            Apaga sua conta, <strong>todos os seus anúncios e fotos</strong> e todos os interesses
                            que você registrou. Esta ação não pode ser desfeita.
                        </p>

                        <!-- POST /perfil/excluir -> UsuarioController@excluir -->
                        <form action="<?= url('/perfil/excluir') ?>" method="post" class="needs-validation row g-3 align-items-end" novalidate
                              data-confirmar="Excluir sua conta DEFINITIVAMENTE? Seus anúncios e fotos serão apagados.">
                            <?= csrf_field() ?>

                            <div class="col-md-5">
                                <label for="senha_exclusao" class="form-label">Confirme com sua senha</label>
                                <input type="password" class="form-control" id="senha_exclusao" name="senha_atual" required
                                       autocomplete="current-password">
                                <div class="invalid-feedback">Informe sua senha.</div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirmar_exclusao" name="confirmar_exclusao" value="1" required>
                                    <label class="form-check-label" for="confirmar_exclusao">Entendo que isto é permanente</label>
                                    <div class="invalid-feedback">Marque para confirmar.</div>
                                </div>
                            </div>

                            <div class="col-md-3 text-md-end">
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="bi bi-trash"></i> Excluir minha conta
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
