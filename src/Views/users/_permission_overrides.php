<?php
$permissionGroups = $permissionGroups ?? [];
$permissionOverrides = $permissionOverrides ?? [];
?>
<section class="mt-4" aria-labelledby="permission-overrides-title">
    <div class="mb-3">
        <h3 id="permission-overrides-title" class="h6 fw-bold mb-1">Permisos individuales</h3>
        <p class="small text-muted mb-0">Por defecto se heredan los permisos del perfil. Usa una excepción solo cuando esta persona deba tener un acceso distinto.</p>
    </div>
    <div class="row g-3">
        <?php foreach ($permissionGroups as $group => $permissions): ?>
            <div class="col-12 col-xl-6">
                <div class="card h-100 border shadow-sm">
                    <div class="card-header bg-light fw-bold"><?php echo htmlspecialchars($group, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($permissions as $key => $label): ?>
                            <?php
                            $value = !array_key_exists($key, $permissionOverrides)
                                ? 'inherit'
                                : ((int) $permissionOverrides[$key] === 1 ? 'allow' : 'deny');
                            ?>
                            <label class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2" for="override-<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="small fw-semibold"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                                <select class="form-select form-select-sm w-auto" id="override-<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" name="overrides[<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>]">
                                    <option value="inherit" <?php echo $value === 'inherit' ? 'selected' : ''; ?>>Heredar perfil</option>
                                    <option value="allow" <?php echo $value === 'allow' ? 'selected' : ''; ?>>Permitir</option>
                                    <option value="deny" <?php echo $value === 'deny' ? 'selected' : ''; ?>>Denegar</option>
                                </select>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
