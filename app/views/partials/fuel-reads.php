<?php
/**
 * Guías de gasolina relacionadas, para las páginas de datos. Solo salen las publicadas.
 * @var ?array $slugs Direcciones de los artículos, por orden de preferencia.
 */
$slugs = $slugs ?? ['cuanto-cuesta-llenar-el-deposito', 'que-dia-es-mas-barato-echar-gasolina', 'cuanto-se-ahorra-en-una-gasolinera-low-cost', 'cuanto-cambia-el-precio-de-una-gasolinera-a-otra', 'como-ahorrar-gasolina', 'es-mas-caro-el-diesel-que-la-gasolina'];
$in = implode(', ', array_fill(0, count($slugs), '?'));
$found = [];
foreach (rows("SELECT slug, type, title FROM posts WHERE status = 'published' AND published_at <= ? AND slug IN ($in)", array_merge([now()], $slugs)) as $p) {
    $found[$p['slug']] = $p;
}
$list = array_values(array_filter(array_map(fn ($s) => $found[$s] ?? null, $slugs)));
if (!$list) {
    return;
}
?>
<section class="block fuel-reads" aria-labelledby="h-reads">
  <h2 id="h-reads">Para gastar menos en gasolina</h2>
  <ul>
    <?php foreach (array_slice($list, 0, 6) as $p): ?><li><a href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?>
  </ul>
</section>
