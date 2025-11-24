<!-- view/configuracion/index.php -->

<div class="container-fluid">
    <?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?= htmlspecialchars($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?pagina=dashboard">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Configuración</li>
        </ol>
    </nav>

    <div class="row">
        <!-- Perfil -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Mi Perfil</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" name="nombre" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Nombre'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Apellido *</label>
                            <input type="text" name="apellido" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Apellido'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo *</label>
                            <input type="email" name="correo" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Correo'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Telefono'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Especialidad</label>
                            <input type="text" name="especialidad" class="form-control" 
                                   value="<?= htmlspecialchars($usuario['Especialidad'] ?? '') ?>">
                        </div>
                        <button type="submit" name="guardar_perfil" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Actualizar Perfil
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ✅ Contraseña mejorada -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Cambio de Contraseña</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="form-contrasena">
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual *</label>
                            <div class="input-group">
                                <input type="password" name="contrasena_actual" id="pass-actual" class="form-control" required>
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('pass-actual')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Ingrese su contraseña actual para verificar identidad.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña *</label>
                            <div class="input-group">
                                <input type="password" name="nueva_contrasena" id="pass-nueva" class="form-control" 
                                       minlength="8" required oninput="validarContrasena()">
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('pass-nueva')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">
                                <div class="progress" style="height: 5px;">
                                    <div id="pass-strength" class="progress-bar" role="progressbar" 
                                         style="width: 0%;"></div>
                                </div>
                                <small>Debe tener al menos 8 caracteres, 1 mayúscula, 1 número.</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva Contraseña *</label>
                            <div class="input-group">
                                <input type="password" name="confirmar_contrasena" id="pass-confirmar" 
                                       class="form-control" minlength="8" required 
                                       oninput="validarConfirmacion()">
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="togglePassword('pass-confirmar')">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div id="error-confirmacion" class="text-danger mt-1" style="display:none;">
                                Las contraseñas no coinciden.
                            </div>
                        </div>

                        <button type="submit" name="cambiar_contrasena" class="btn btn-danger">
                            <i class="bi bi-key me-2"></i>Cambiar Contraseña
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    const icon = input.nextElementSibling.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function validarContrasena() {
    const pass = document.getElementById('pass-nueva').value;
    const strength = document.getElementById('pass-strength');
    
    let score = 0;
    if (pass.length >= 8) score += 25;
    if (/[A-Z]/.test(pass)) score += 25;
    if (/[0-9]/.test(pass)) score += 25;
    if (/[^A-Za-z0-9]/.test(pass)) score += 25;

    strength.style.width = score + '%';
    strength.className = 'progress-bar';
    if (score < 50) strength.classList.add('bg-danger');
    else if (score < 75) strength.classList.add('bg-warning');
    else strength.classList.add('bg-success');
}

function validarConfirmacion() {
    const pass1 = document.getElementById('pass-nueva').value;
    const pass2 = document.getElementById('pass-confirmar').value;
    const error = document.getElementById('error-confirmacion');
    
    if (pass1 && pass2 && pass1 !== pass2) {
        error.style.display = 'block';
        document.querySelector('button[name="cambiar_contrasena"]').disabled = true;
    } else {
        error.style.display = 'none';
        document.querySelector('button[name="cambiar_contrasena"]').disabled = false;
    }
}
</script>

<style>
.form-text small { font-size: 0.85rem; color: #6c757d; }
.progress { margin-top: 0.25rem; }
</style>