document.addEventListener('DOMContentLoaded', () => {
    //هذا يعني أن JavaScript ينتظر حتى يتم تحميل HTML بالكامل قبل تنفيذ الكود.
    const manager = document.getElementById('categoryManager');//هنا نصل إلى العنصر الأساسي الذي يحتوي على واجهة إدارة التصنيفات.
    if (!manager) return;

    const apiUrl = manager.dataset.apiUrl;//فتقرأ قيمة data-api-url من HTML.
    const api = window.SkillBridgeAdminApi;//نربط ملف Categories بالملف الأول api.js.
    //تخزين عناصر الصفحة
    const filters = document.getElementById('categoryFilters');
    const searchInput = document.getElementById('categorySearch');
    const table = document.getElementById('categoriesTable');
    const count = document.getElementById('categoriesCount');
    const pagination = document.getElementById('categoriesPagination');
    const message = document.getElementById('categoriesMessage');
    const form = document.getElementById('categoryForm');
    const nameInput = document.getElementById('categoryName');
    const descriptionInput = document.getElementById('categoryDescription');
    const heading = document.getElementById('categoryFormHeading');
    const saveButton = document.getElementById('saveCategoryButton');
    const cancelButton = document.getElementById('cancelCategoryEdit');
    const categoriesById = new Map();//متغيرات تخزين الحالة /mapهي طريقة لتخزين البيانات على شكل Key وValue.
    JSON.parse(manager.dataset.initialCategories).forEach((category) => {
        categoriesById.set(String(category.id), category);
    });
    let currentPage = Number(manager.dataset.currentPage);
    let searchTimer;
//هذه الدالة تنشئ خلية داخل جدول HTML.
    function addCell(row, value, className = '') {
        const cell = document.createElement('td');//لاضافة النص بطريقة امنة
        cell.textContent = value;
        if (className) cell.className = className;
        row.appendChild(cell);
        return cell;
    }
//هذه الدالة تنشئ أزرار Edit وDelete لكل Category.
    function addAction(container, category, label, icon, attribute, disabled = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `b sm${label === 'Delete' ? ' b-danger' : ''}`;
        button.setAttribute('aria-label', `${label} ${category.name}`);
        button.dataset[attribute] = category.id;//فتضيف ID التصنيف إلى الزر حتى نعرف أي Category يريد المستخدم تعديلها أو حذفها.
        button.disabled = disabled;//تعطّل الزر إذا كان الحذف غير مسموح.
        button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        container.appendChild(button);
    }
//هذه الدالة مسؤولة عن عرض البيانات داخل الجدول.
    function displayCategories(categories) {
        categoriesById.clear();//نمسح البيانات القديمة من Map.نمسح محتويات الجدول القديمة.
        table.replaceChildren();

        if (!categories.length) {//نمر على كل Category وننشئ لها صفاً في الجدول.
            const row = document.createElement('tr');
            const cell = addCell(row, 'No categories found.', 'mu');
            cell.colSpan = 3;
            table.appendChild(row);
            return;
        }

        categories.forEach((category) => {
            categoriesById.set(String(category.id), category);
            const row = document.createElement('tr');
            const nameCell = document.createElement('td');
            const name = document.createElement('b');
            name.textContent = category.name;
            nameCell.appendChild(name);
            if (category.description) {
                const description = document.createElement('span');
                description.className = 'xs mu';
                description.textContent = category.description;
                nameCell.append(document.createElement('br'), description);
            }
            row.appendChild(nameCell);
            addCell(row, String(category.skills_count));

            const actionCell = document.createElement('td');
            const actions = document.createElement('div');
            actions.className = 'actions';
            addAction(actions, category, 'Edit', 'fa-pen', 'editCategory');
            addAction(actions, category, 'Delete', 'fa-trash', 'deleteCategory', Number(category.skills_count) > 0);
            actionCell.appendChild(actions);
            row.appendChild(actionCell);
            table.appendChild(row);
        });
    }
//هذه الدالة تنشئ أزرار التنقل بين الصفحات.
// meta هي معلومات Pagination القادمة من Laravel.
    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;

        const summary = document.createElement('span');
        summary.className = 'small mu';
        summary.textContent = `Page ${meta.current_page} of ${meta.last_page}`;
        pagination.appendChild(summary);
        [
            ['Previous', meta.current_page - 1, meta.current_page <= 1],
            ['Next', meta.current_page + 1, meta.current_page >= meta.last_page],
        ].forEach(([label, page, disabled]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'b sm';
            button.textContent = label;
            button.disabled = disabled;
            button.dataset.page = String(page);
            pagination.appendChild(button);
        });
    }
//هذه الدالة مسؤولة عن جلب التصنيفات من Laravel وعرضها في الصفحة.
/**نا نجهز Query Parameters:
- q: كلمة البحث التي كتبها المستخدم.
- per_page: عدد العناصر في كل صفحة، وهنا 50.
- page: رقم الصفحة الحالية 
تجهيز بيانات البحث والصفحة */
    async function loadCategories(page = 1) {
        table.innerHTML = '<tr><td colspan="3">Loading categories…</td></tr>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            per_page: '50',
            page: String(page),
        });
        try {//إرسال الطلب
            /**هنا يحدث الربط الحقيقي بين JavaScript وLaravel.
نستدعي request() الموجودة في api.js، وهي بدورها تستخدم fetch().  */
            const result = await api.request(`${apiUrl}?${params}`);
            //إذا طلبنا صفحة رقمها أكبر من آخر صفحة موجودة، نرجع إلى آخر صفحة متاحة.
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await loadCategories(result.meta.last_page);
                return;
            }
            //عرض البيانات
            displayCategories(result.data);//لتصنيفات نفسها.
            renderPagination(result.meta);//معلومات الصفحة
            //عرض عدد التصنيفات إذا كان العدد 1 يعرض Category، وإذا كان أكثر يعرض Categories.
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'category' : 'categories'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {//معالجة الأخطاء
            table.innerHTML = '<tr><td colspan="3">Categories could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }
/**هذه الدالة تعيد الفورم إلى وضع الإضافة الجديد.

مثلاً إذا كنتِ تعدلين Category، ثم ضغطتِ Cancel:
- نحذف ID التصنيف من الفورم.
- نفرغ حقل الاسم.
- نفرغ حقل الوصف.
- نغير العنوان إلى New category.
- نغير الزر إلى Create category.
- نخفي زر Cancel. */
    function clearEditing() {
        delete form.dataset.categoryId;
        nameInput.value = '';
        descriptionInput.value = '';
        heading.innerHTML = '<i class="fa-solid fa-plus"></i> New category';
        saveButton.textContent = 'Create category';
        cancelButton.hidden = true;
    }

    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        loadCategories(1);
    });
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => loadCategories(1), 250);
    });
    pagination.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-page]');
        if (button && !button.disabled) loadCategories(Number(button.dataset.page));
    });
//البحث عن التصنيفات
/**عندما يضغط المستخدم زر البحث:
- submit: يستمع لإرسال الفورم.
- preventDefault(): يمنع إعادة تحميل الصفحة.
- loadCategories(1): يجلب النتائج ويبدأ من الصفحة الأولى.
وهذا يسمى Asynchronous Search. */
    table.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-edit-category], button[data-delete-category]');
        if (!button) return;
        const category = categoriesById.get(button.dataset.editCategory || button.dataset.deleteCategory);
        if (!category) return;

        if (button.hasAttribute('data-edit-category')) {
            form.dataset.categoryId = category.id;
            nameInput.value = category.name;
            descriptionInput.value = category.description || '';
            heading.innerHTML = '<i class="fa-solid fa-pen"></i> Edit category';
            saveButton.textContent = 'Save changes';
            cancelButton.hidden = false;
            nameInput.focus();
            return;
        }

        if (!window.confirm(`Delete category “${category.name}”?`)) return;
        try {
            const result = await api.request(`${apiUrl}/${category.id}`, { method: 'DELETE' });
            await loadCategories(currentPage);
            api.showMessage(message, result?.message || 'Category deleted.');
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const categoryId = form.dataset.categoryId;
        const data = { name: nameInput.value.trim(), description: descriptionInput.value.trim() };
        try {
            const result = await api.request(categoryId ? `${apiUrl}/${categoryId}` : apiUrl, {
                method: categoryId ? 'PATCH' : 'POST',
                body: JSON.stringify(data),
            });
            clearEditing();
            await loadCategories(categoryId ? currentPage : 1);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

    cancelButton.addEventListener('click', clearEditing);
});
