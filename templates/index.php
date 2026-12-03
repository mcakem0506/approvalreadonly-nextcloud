<?php
/** @var array $_ */

?>
<div id="approvalreadonly-root" class="approvalreadonly-root">
 <h2>Фиксация документов</h2>
 <p>После получения письменного согласования выберите файл и зафиксируйте его. Снять защиту сможет только пользователь, установивший её.</p>
 <div class="ar-toolbar"><button id="ar-up" type="button">↑ Вверх</button><button id="ar-reload" type="button">Обновить</button><strong id="ar-path">/</strong></div>
 <button id="ar-return" type="button" hidden>← Вернуться к файлам</button>
 <p id="ar-compact-note" role="status"></p>
 <p id="ar-message" role="status" aria-live="polite"></p>
 <div id="ar-browser" role="region" aria-label="Файлы"></div>
 <section id="ar-actions" hidden><h3 id="ar-selected"></h3><p id="ar-status"></p>
 <div id="ar-reason-wrap"><label for="ar-reason">Основание фиксации (обязательно)</label>
 <input id="ar-reason" required maxlength="1000" placeholder="Например, письмо комитента от 03.12.2026" /></div>
 <div class="ar-buttons"><button id="ar-lock" type="button">Зафиксировать документ</button><button id="ar-unlock" type="button">Снять защиту</button></div>
 <div class="ar-history" id="ar-history-container"><h4>История фиксаций</h4><p id="ar-history-message">Выберите документ</p><div class="ar-history-scroll"><table class="ar-history-table"><thead><tr><th>Дата</th><th>Действие</th><th>Сотрудник</th><th>Основание</th></tr></thead><tbody id="ar-history"></tbody></table></div></div>
 </section>
</div>
