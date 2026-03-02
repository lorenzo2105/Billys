<?php $isEdit = !empty($product); ?>
<?php $old = \App\Core\Session::getFlash('old') ?? []; ?>
<?php $errors = \App\Core\Session::getFlash('errors') ?? []; ?>

<div class="admin-card">
    <div class="admin-card__header">
        <h2><?= $isEdit ? 'Modifier le produit' : 'Nouveau produit' ?></h2>
        <a href="<?= $baseUrl ?>/admin/products" class="btn btn--sm btn--outline">← Retour</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert--error">
            <?php foreach ($errors as $field => $msgs): ?>
                <?php foreach ($msgs as $msg): ?>
                    <p><?= htmlspecialchars($msg) ?></p>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data"
          action="<?= $baseUrl ?>/admin/product/<?= $isEdit ? 'update/' . $product['id'] : 'store' ?>"
          class="admin-form">
        <?= $csrf ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nom du produit *</label>
                <input type="text" id="name" name="name" required
                       value="<?= htmlspecialchars($old['name'] ?? $product['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="category_id">Catégorie *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"
                            <?= (int)($old['category_id'] ?? $product['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Prix (€) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required
                       value="<?= htmlspecialchars($old['price'] ?? $product['price'] ?? '0') ?>">
            </div>

            <div class="form-group">
                <label for="status">Statut</label>
                <select id="status" name="status">
                    <?php $currentStatus = $old['status'] ?? $product['status'] ?? 'available'; ?>
                    <option value="available" <?= $currentStatus === 'available' ? 'selected' : '' ?>>Disponible</option>
                    <option value="unavailable" <?= $currentStatus === 'unavailable' ? 'selected' : '' ?>>Indisponible</option>
                    <option value="out_of_stock" <?= $currentStatus === 'out_of_stock' ? 'selected' : '' ?>>Rupture de stock</option>
                </select>
            </div>

            <div class="form-group form-group--full">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?= htmlspecialchars($old['description'] ?? $product['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="image">Image</label>
                <input type="file" id="image" name="image" accept="image/*">
                <?php if ($isEdit && $product['image']): ?>
                    <img src="<?= $baseUrl ?>/<?= htmlspecialchars($product['image']) ?>" class="form-preview" alt="">
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="sort_order">Ordre d'affichage</label>
                <input type="number" id="sort_order" name="sort_order" min="0"
                       value="<?= htmlspecialchars($old['sort_order'] ?? $product['sort_order'] ?? '0') ?>">
            </div>

            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1"
                        <?= ($old['is_featured'] ?? $product['is_featured'] ?? 0) ? 'checked' : '' ?>>
                    Produit mis en avant (Best-Seller)
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary btn--lg">
                <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?>
            </button>
            <a href="<?= $baseUrl ?>/admin/products" class="btn btn--outline btn--lg">Annuler</a>
        </div>
    </form>
</div>
