<?php $months = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']; ?>
<section class="content-page">
    <p class="eyebrow">ADMINISTRACIÓN</p><h1>Reportes</h1>
    <section class="panel-card">
        <form method="get" class="report-filters">
            <fieldset><legend>Periodo</legend>
                <label class="check-option"><input type="radio" name="mode" value="daily" <?= $mode === 'daily' ? 'checked' : '' ?> onchange="this.form.submit()"> Diario</label>
                <label class="check-option"><input type="radio" name="mode" value="monthly" <?= $mode === 'monthly' ? 'checked' : '' ?> onchange="this.form.submit()"> Mensual</label>
            </fieldset>
            <?php if ($mode === 'daily'): ?>
                <label>Fecha<input type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>"></label>
            <?php else: ?>
                <label>Mes<select name="month"><?php foreach ($months as $number => $label): ?><option value="<?= sprintf('%02d', $number) ?>" <?= $month === sprintf('%02d', $number) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                <label>Año<select name="year"><?php for ($optionYear = $currentYear; $optionYear >= $currentYear - 10; $optionYear--): ?><option value="<?= $optionYear ?>" <?= (int) $year === $optionYear ? 'selected' : '' ?>><?= $optionYear ?></option><?php endfor; ?></select></label>
            <?php endif; ?>
            <button class="button button-dark" type="submit">Consultar</button>
        </form>
    </section>
    <div class="metrics-grid">
        <article class="metric-card"><p>Ventas completadas</p><strong><?= (int) $summary['sale_count'] ?></strong></article>
        <article class="metric-card"><p>Total vendido</p><strong>$<?= number_format((float) $summary['total'], 2) ?></strong></article>
        <article class="metric-card"><p>Productos registrados</p><strong><?= (int) $inventory['product_count'] ?></strong></article>
        <article class="metric-card"><p>Productos activos</p><strong><?= (int) $inventory['active_product_count'] ?></strong></article>
        <article class="metric-card"><p>Unidades en inventario</p><strong><?= (int) $inventory['units_in_stock'] ?></strong></article>
        <article class="metric-card"><p>Valor del inventario</p><strong>$<?= number_format((float) $inventory['inventory_value'], 2) ?></strong></article>
    </div>
    <section class="panel-card history-panel"><h2><?= $mode === 'daily' ? 'Detalle del día' : 'Resumen por día' ?></h2>
        <?php if ($details === []): ?><p class="form-intro">No hay ventas en el periodo seleccionado.</p>
        <?php elseif ($mode === 'daily'): ?>
            <div class="table-wrap"><table><thead><tr><th>Venta</th><th>Hora</th><th>Cliente</th><th>Productos</th><th>Método</th><th>Total</th></tr></thead><tbody>
                <?php foreach ($details as $sale): ?><tr><td>#<?= (int) $sale['id'] ?></td><td><?= e(date('H:i', strtotime($sale['created_at']))) ?></td><td><?= e($sale['customer_name'] ?? 'Cliente') ?></td><td><?= e($sale['items'] ?? '') ?></td><td><?= e(payment_label($sale['payment_method'])) ?></td><td>$<?= number_format((float) $sale['total'], 2) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Ventas</th><th>Total vendido</th></tr></thead><tbody>
                <?php foreach ($details as $day): ?><tr><td><?= e($day['sale_day']) ?></td><td><?= (int) $day['sale_count'] ?></td><td>$<?= number_format((float) $day['total'], 2) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
    <section class="panel-card history-panel"><h2>Inventario por categoría</h2>
        <div class="table-wrap"><table><thead><tr><th>Categoría</th><th>Productos</th><th>Unidades</th><th>Valor</th></tr></thead><tbody>
            <?php foreach ($inventoryByCategory as $category): ?><tr>
                <td><?= e(ucfirst($category['category'])) ?></td><td><?= (int) $category['product_count'] ?></td>
                <td><?= (int) $category['units_in_stock'] ?></td><td>$<?= number_format((float) $category['inventory_value'], 2) ?></td>
            </tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <section class="panel-card history-panel"><h2>Ventas por categoría</h2>
        <?php if ($categorySales === []): ?><p class="form-intro">No hay ventas por categoría en el periodo.</p>
        <?php else: ?><div class="table-wrap"><table><thead><tr><th>Categoría</th><th>Unidades vendidas</th><th>Total vendido</th></tr></thead><tbody>
            <?php foreach ($categorySales as $category): ?><tr>
                <td><?= e(ucfirst($category['category'])) ?></td><td><?= (int) $category['units_sold'] ?></td>
                <td>$<?= number_format((float) $category['sales_total'], 2) ?></td>
            </tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
    <section class="panel-card history-panel"><h2>Productos más vendidos</h2>
        <?php if ($bestSellingProducts === []): ?><p class="form-intro">No hay productos vendidos en el periodo.</p>
        <?php else: ?><div class="table-wrap"><table><thead><tr><th>Producto</th><th>Unidades vendidas</th><th>Total vendido</th></tr></thead><tbody>
            <?php foreach ($bestSellingProducts as $product): ?><tr>
                <td><?= e($product['product_name']) ?></td><td><?= (int) $product['units_sold'] ?></td>
                <td>$<?= number_format((float) $product['sales_total'], 2) ?></td>
            </tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
    <section class="panel-card history-panel"><h2>Fechas de mayor y menor venta</h2>
        <?php if ($salesExtremes['highest'] === null): ?><p class="form-intro">No hay ventas completadas en el periodo.</p>
        <?php else: ?><div class="table-wrap"><table><thead><tr><th>Indicador</th><th>Fecha</th><th>Ventas</th><th>Total</th></tr></thead><tbody>
            <tr><td>Mayor venta</td><td><?= e($salesExtremes['highest']['sale_day']) ?></td><td><?= (int) $salesExtremes['highest']['sale_count'] ?></td><td>$<?= number_format((float) $salesExtremes['highest']['sales_total'], 2) ?></td></tr>
            <tr><td>Menor venta</td><td><?= e($salesExtremes['lowest']['sale_day']) ?></td><td><?= (int) $salesExtremes['lowest']['sale_count'] ?></td><td>$<?= number_format((float) $salesExtremes['lowest']['sales_total'], 2) ?></td></tr>
        </tbody></table></div><?php endif; ?>
    </section>
    <section class="panel-card history-panel"><h2>Reporte de clientes</h2>
        <?php if ($customers === []): ?><p class="form-intro">No hay clientes registrados.</p>
        <?php else: ?><div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Correo</th><th>Teléfono</th><th>Ventas</th><th>Total comprado</th></tr></thead><tbody>
            <?php foreach ($customers as $customer): ?><tr>
                <td><?= e($customer['name'] . ' ' . $customer['last_name']) ?></td><td><?= e($customer['email']) ?></td>
                <td><?= e($customer['phone'] ?? '') ?></td><td><?= (int) $customer['sale_count'] ?></td>
                <td>$<?= number_format((float) $customer['sales_total'], 2) ?></td>
            </tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section>
</section>
