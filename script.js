document.addEventListener('DOMContentLoaded', () => {
    // --- Elements ---
    const studentsGrid = document.getElementById('students-grid');
    const searchInput = document.getElementById('search-input');
    const filterClass = document.getElementById('filter-class');
    const filterPayment = document.getElementById('filter-payment');
    const filterPermission = document.getElementById('filter-permission');
    const btnAddStudent = document.getElementById('btn-add-student');
    const btnManageClasses = document.getElementById('btn-manage-classes');
    const btnUnpaidReminders = document.getElementById('btn-unpaid-reminders');
    const btnBackup = document.getElementById('btn-backup');
    const paginationContainer = document.getElementById('pagination-container');
    const btnClearFilters = document.getElementById('btn-clear-filters');

    // Modals
    const studentModal = document.getElementById('student-modal');
    const classModal = document.getElementById('class-modal');
    const profileModal = document.getElementById('profile-modal');
    const btnCloseStudentModal = document.querySelector('.close-modal');
    const btnCloseClassModal = document.querySelector('.close-class-modal');
    const btnCloseProfileModal = document.querySelector('.close-profile-modal');
    const modalTitle = document.getElementById('modal-title');
    const progressModal = document.getElementById('progress-modal');
    const progressMessage = document.getElementById('progress-message');
    const progressDetails = document.getElementById('progress-details');

    // Forms
    const studentForm = document.getElementById('student-form');
    const classForm = document.getElementById('class-form');
    const studentClassSelect = document.getElementById('student-class-select');
    const classList = document.getElementById('class-list');

    // Profile Elements
    const profilePhoto = document.getElementById('profile-photo');
    const profileName = document.getElementById('profile-name');
    const profileClass = document.getElementById('profile-class');
    const profileEmail = document.getElementById('profile-email');
    const profilePhone = document.getElementById('profile-phone');
    const profileDob = document.getElementById('profile-dob');
    const profileDni = document.getElementById('profile-dni');
    const profilePermission = document.getElementById('profile-permission');
    const btnEditStudent = document.getElementById('btn-edit-student');
    const btnDeleteStudent = document.getElementById('btn-delete-student');

    // Payments Elements
    const paymentYearSelect = document.getElementById('payment-year');
    const paymentMonthsGrid = document.getElementById('payment-months');

    // Confirm Modal Elements
    const confirmModal = document.getElementById('confirm-modal');
    const confirmTitle = document.getElementById('confirm-title');
    const confirmMessage = document.getElementById('confirm-message');
    const confirmIcon = document.getElementById('confirm-icon');
    const confirmPromptContainer = document.getElementById('confirm-prompt-container');
    const confirmPromptInput = document.getElementById('confirm-prompt-input');
    const btnConfirmOk = document.getElementById('btn-confirm-ok');
    const btnConfirmCancel = document.getElementById('btn-confirm-cancel');

    // --- State ---
    let classes = [];
    let currentStudent = null;
    let currentPage = 1;
    const studentsPerPage = 10;

    // --- Initialization ---
    checkLogin();
    loadClasses();
    loadStudents();

    // --- Auth Functions ---
    async function checkLogin() {
        try {
            const res = await fetch('api/auth.php');
            const data = await res.json();
            if (!data.authenticated) {
                window.location.href = 'login.html';
            } else {
                // Display User Name
                const userNameDisplay = document.getElementById('userNameDisplay');
                const userInfo = document.getElementById('userInfo');
                if (userNameDisplay && data.nombre) {
                    userNameDisplay.textContent = data.nombre;
                }
                if (userInfo) userInfo.style.display = 'block';
            }
        } catch (err) {
            console.error(err);
        }
    }

    // Refactored Logout Function
    async function logoutUser() {
        try {
            await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'logout' })
            });
            window.location.href = 'login.html';
        } catch (err) {
            console.error(err);
        }
    }

    const btnLogoutSidebar = document.getElementById('btn-logout-sidebar');
    if (btnLogoutSidebar) {
        btnLogoutSidebar.addEventListener('click', (e) => {
            e.preventDefault();
            logoutUser();
        });
    }

    if (btnBackup) {
        btnBackup.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = 'api/backup.php';
        });
    }

    // --- User Dropdown Toggle ---
    const userToggle = document.getElementById('userToggle');
    const userDropdown = document.getElementById('userDropdown');

    if (userToggle && userDropdown) {
        userToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!userDropdown.contains(e.target) && !userToggle.contains(e.target)) {
                userDropdown.classList.remove('show');
            }
        });
    }

    // --- Mobile Sidebar Toggle ---
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    if (mobileMenuToggle && sidebar && sidebarOverlay) {
        mobileMenuToggle.addEventListener('click', () => {
            console.log("Toggle clicked");
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });

        // Close sidebar when clicking a link inside it (UX improvement)
        const sidebarLinks = sidebar.querySelectorAll('a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', () => {
                // If it's the logout button, let the other handler do its job but close sidebar
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            });
        });
    }

    // --- Inactivity Timer ---
    const INACTIVITY_LIMIT = 3 * 60 * 1000; // 3 minutes
    let inactivityTimer;

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        // Only set the timer if we are effectively "logged in" (or on this page)
        // Since this script is only for the main dashboard (index.html), we assume we want this active.
        inactivityTimer = setTimeout(() => {
            console.log('Inactivity timeout reached. Logging out...');

            // Remove listeners so interaction with the modal doesn't reset the timer
            ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(eventName => {
                window.removeEventListener(eventName, resetInactivityTimer);
            });

            // Cerrar sesión inmediatamente en el servidor para evitar bypass mediante manipulación del DOM
            fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'logout' })
            });

            showCustomConfirm('Sesión Cerrada', 'Se ha cerrado la sesión por inactividad', { isConfirm: false, type: 'warning' })
                .then(() => {
                    window.location.href = 'login.html';
                });
        }, INACTIVITY_LIMIT);
    }

    // Monitor common user interactions
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(eventName => {
        window.addEventListener(eventName, resetInactivityTimer);
    });

    // Initialize timer
    resetInactivityTimer();

    // Global Fetch Interceptor to handle 401s (Basic implementation by wrapping calls or just checking errors)
    // For simplicity in this existing codebase, we will add a helper or just rely on the API returning error which we might catch.
    // Better: Helper function for fetch that checks status.

    async function authenticatedFetch(url, options = {}) {
        const res = await fetch(url, options);
        if (res.status === 401) {
            window.location.href = 'login.html';
            return null; // Stop processing
        }
        return res;
    }

    // --- Event Listeners ---

    // Modals
    btnAddStudent.addEventListener('click', () => {
        studentForm.reset();
        document.getElementById('student-id').value = '';
        document.getElementById('student-publicar-redes').checked = false;
        if (modalTitle) modalTitle.textContent = 'Nuevo Alumno';
        // Hide payments section for new students
        document.getElementById('edit-payments-section').style.display = 'none';
        openModal(studentModal);
    });

    btnManageClasses.addEventListener('click', () => {
        openModal(classModal);
        renderClassList();
    });

    if (btnUnpaidReminders) {
        btnUnpaidReminders.addEventListener('click', async (e) => {
            e.preventDefault();
            const confirmed = await showCustomConfirm(
                'Enviar Recordatorios',
                '¿Estás seguro de que deseas enviar un correo de recordatorio a todos los alumnos que no hayan pagado este mes?',
                { type: 'warning' }
            );

            if (confirmed) {
                try {
                    // 1. Get List of Unpaid Students
                    openModal(progressModal);
                    progressMessage.textContent = 'Obteniendo lista de alumnos...';
                    progressDetails.textContent = 'Por favor espera...';

                    // Use limit=0 to get ALL unpaid students
                    const resList = await authenticatedFetch('api/alumnos.php?pago_status=0&limit=0');
                    if (!resList) {
                        closeModal(progressModal);
                        return;
                    }
                    const dataList = await resList.json();
                    const studentsToSend = dataList.data || [];

                    if (studentsToSend.length === 0) {
                        closeModal(progressModal);
                        showCustomConfirm('Información', 'No hay alumnos pendientes de pago este mes.', { isConfirm: false, type: 'info' });
                        return;
                    }

                    // 2. Iterate and Send
                    let successCount = 0;
                    let failCount = 0;
                    const total = studentsToSend.length;

                    for (let i = 0; i < total; i++) {
                        const student = studentsToSend[i];
                        const remaining = total - (i + 1);

                        progressMessage.textContent = `Enviando recordatorios... (${i + 1}/${total})`;
                        progressDetails.textContent = `Enviando a: ${student.nombre} ${student.apellidos}\nRestantes: ${remaining}`;

                        try {
                            const resSend = await authenticatedFetch('api/alumnos.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    action: 'send_single_reminder',
                                    id: student.id
                                })
                            });

                            if (resSend && resSend.ok) {
                                const dataSend = await resSend.json();
                                if (dataSend.success) {
                                    successCount++;
                                } else {
                                    console.error(`Error sending to ${student.id}:`, dataSend);
                                    failCount++;
                                }
                            } else {
                                failCount++;
                            }
                        } catch (err) {
                            console.error(`Exception sending to ${student.id}`, err);
                            failCount++;
                        }
                    }

                    // 3. Finish
                    closeModal(progressModal);

                    let resultMsg = `Se han enviado ${successCount} correos correctamente.`;
                    if (failCount > 0) {
                        resultMsg += ` Hubo ${failCount} fallos.`;
                    }

                    showCustomConfirm(
                        'Proceso Completado',
                        resultMsg,
                        { isConfirm: false, type: successCount > 0 ? 'success' : 'warning' }
                    );

                } catch (err) {
                    console.error(err);
                    closeModal(progressModal);
                    showCustomConfirm('Error', 'Error inesperado durante el proceso', { isConfirm: false, type: 'danger' });
                }
            }
        });
    }

    btnCloseStudentModal.addEventListener('click', () => closeModal(studentModal));
    btnCloseClassModal.addEventListener('click', () => closeModal(classModal));
    if (btnCloseProfileModal) btnCloseProfileModal.addEventListener('click', () => closeModal(profileModal));



    // Profile Actions
    if (btnEditStudent) {
        btnEditStudent.addEventListener('click', () => {
            closeModal(profileModal);
            openEditStudentModal();
        });
    }

    if (btnDeleteStudent) {
        btnDeleteStudent.addEventListener('click', () => {
            deleteStudent();
        });
    }

    // Filters
    searchInput.addEventListener('input', () => { currentPage = 1; loadStudents(); });
    filterClass.addEventListener('change', () => { currentPage = 1; loadStudents(); });
    filterPayment.addEventListener('change', () => { currentPage = 1; loadStudents(); });
    filterPermission.addEventListener('change', () => { currentPage = 1; loadStudents(); });

    if (btnClearFilters) {
        btnClearFilters.addEventListener('click', () => {
            searchInput.value = '';
            filterClass.value = '';
            filterPayment.value = '';
            filterPermission.value = '';
            currentPage = 1;
            loadStudents();
        });
    }

    // Payments
    if (paymentYearSelect) {
        paymentYearSelect.addEventListener('change', () => {
            if (currentStudent) loadPayments(currentStudent.id);
        });
    }

    // Forms
    studentForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(studentForm);

        // Check if it's a new student (ID is empty)
        const isNewStudent = !formData.get('id');

        // Show progress if it's a new student (since we always send email)
        if (isNewStudent) {
            openModal(progressModal);
            progressMessage.textContent = 'Guardando Alumno...';
            progressDetails.textContent = 'Enviando correo de bienvenida, esto puede tardar unos segundos...';
        }

        try {
            const res = await authenticatedFetch('api/alumnos.php', {
                method: 'POST',
                body: formData
            });

            if (isNewStudent) closeModal(progressModal);

            if (!res) return;
            const data = await res.json();

            if (res.ok) {
                closeModal(studentModal);
                studentForm.reset();
                loadStudents();
                showCustomConfirm('Éxito', formData.get('id') ? 'Alumno actualizado correctamente' : 'Alumno guardado y correo enviado correctamente', { isConfirm: false, type: 'success' });
            } else {
                showCustomConfirm('Error', data.error, { isConfirm: false, type: 'danger' });
            }
        } catch (err) {
            console.error(err);
            if (isNewStudent) closeModal(progressModal);
            showCustomConfirm('Error', 'Error al guardar alumno', { isConfirm: false, type: 'danger' });
        }
    });

    classForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(classForm);
        const data = Object.fromEntries(formData.entries());

        try {
            const res = await authenticatedFetch('api/clases.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            if (!res) return;
            const result = await res.json();

            if (res.ok) {
                classForm.reset();
                loadClasses();
            } else {
                showCustomConfirm('Error', result.error, { isConfirm: false, type: 'danger' });
            }
        } catch (err) {
            console.error(err);
            showCustomConfirm('Error', 'Error al crear clase', { isConfirm: false, type: 'danger' });
        }
    });

    // --- Functions ---

    function openModal(modal) {
        if (modal) modal.style.display = 'flex';
    }

    function closeModal(modal) {
        if (modal) modal.style.display = 'none';
    }

    /**
     * Custom Confirmation/Alert Modal
     * @param {string} title - Modal Title
     * @param {string} message - Modal message
     * @param {object} options - { isConfirm, type, isPrompt, defaultValue }
     * @returns {Promise} Resolves with true/false (confirm) or string (prompt)
     */
    function showCustomConfirm(title, message, options = {}) {
        const { isConfirm = true, type = 'info', isPrompt = false, defaultValue = '' } = options;

        return new Promise((resolve) => {
            confirmTitle.textContent = title;
            confirmMessage.textContent = message;

            // Reset icon
            confirmIcon.className = 'confirm-icon ' + type;
            let iconMarkup = '<i class="fas fa-info-circle"></i>';
            if (type === 'success') iconMarkup = '<i class="fas fa-check-circle"></i>';
            if (type === 'warning') iconMarkup = '<i class="fas fa-exclamation-triangle"></i>';
            if (type === 'danger') iconMarkup = '<i class="fas fa-exclamation-circle"></i>';
            confirmIcon.innerHTML = iconMarkup;

            // Prompt handling
            if (isPrompt) {
                confirmPromptContainer.style.display = 'block';
                confirmPromptInput.value = defaultValue;
                setTimeout(() => confirmPromptInput.focus(), 100);
            } else {
                confirmPromptContainer.style.display = 'none';
            }

            // Buttons
            btnConfirmCancel.style.display = isConfirm || isPrompt ? 'block' : 'none';

            const onOk = () => {
                cleanup();
                if (isPrompt) resolve(confirmPromptInput.value.trim());
                else resolve(true);
            };

            const onCancel = () => {
                cleanup();
                resolve(false);
            };

            const cleanup = () => {
                btnConfirmOk.removeEventListener('click', onOk);
                btnConfirmCancel.removeEventListener('click', onCancel);
                closeModal(confirmModal);
            };

            btnConfirmOk.addEventListener('click', onOk);
            btnConfirmCancel.addEventListener('click', onCancel);

            openModal(confirmModal);
        });
    }

    function openEditStudentModal() {
        if (!currentStudent) return;

        if (modalTitle) modalTitle.textContent = 'Editar Alumno';
        document.getElementById('student-id').value = currentStudent.id;

        // Populate inputs
        // Note: Check input names match form
        studentForm.nombre.value = currentStudent.nombre;
        studentForm.apellidos.value = currentStudent.apellidos;
        studentForm.dni.value = currentStudent.dni || '';
        studentForm.email.value = currentStudent.email;
        studentForm.telefono.value = currentStudent.telefono;
        studentForm.fecha_nacimiento.value = currentStudent.fecha_nacimiento;
        studentForm.clase_id.value = currentStudent.clase_id || '';
        document.getElementById('student-publicar-redes').checked = currentStudent.publicar_redes == 1;

        // Parent Data
        studentForm.nombre_madre.value = currentStudent.nombre_madre || '';
        studentForm.apellidos_madre.value = currentStudent.apellidos_madre || '';
        studentForm.dni_madre.value = currentStudent.dni_madre || '';
        studentForm.email_madre.value = currentStudent.email_madre || '';
        studentForm.telefono_madre.value = currentStudent.telefono_madre || '';
        studentForm.fecha_nacimiento_madre.value = currentStudent.fecha_nacimiento_madre || '';

        studentForm.nombre_padre.value = currentStudent.nombre_padre || '';
        studentForm.apellidos_padre.value = currentStudent.apellidos_padre || '';
        studentForm.dni_padre.value = currentStudent.dni_padre || '';
        studentForm.email_padre.value = currentStudent.email_padre || '';
        studentForm.telefono_padre.value = currentStudent.telefono_padre || '';
        studentForm.fecha_nacimiento_padre.value = currentStudent.fecha_nacimiento_padre || '';

        if (currentStudent) {
            // Show payments section
            document.getElementById('edit-payments-section').style.display = 'block';
            initYearSelect();
            loadPayments(currentStudent.id);
        } else {
            document.getElementById('edit-payments-section').style.display = 'none';
        }

        openModal(studentModal);
    }

    async function deleteStudent() {
        if (!currentStudent) return;
        const confirmed = await showCustomConfirm('Eliminar Alumno', `¿Seguro que quieres eliminar a ${currentStudent.nombre}?`, { type: 'danger' });
        if (confirmed) {
            try {
                const res = await authenticatedFetch(`api/alumnos.php?id=${currentStudent.id}`, {
                    method: 'DELETE'
                });
                if (!res) return;

                if (res.ok) {
                    closeModal(profileModal);
                    loadStudents();
                    showCustomConfirm('Éxito', 'Alumno eliminado correctamente', { isConfirm: false, type: 'success' });
                } else {
                    const data = await res.json();
                    showCustomConfirm('Error', data.error, { isConfirm: false, type: 'danger' });
                }
            } catch (err) {
                console.error(err);
                showCustomConfirm('Error', 'Error al eliminar alumno', { isConfirm: false, type: 'danger' });
            }
        }
    }

    async function loadClasses() {
        try {
            const res = await authenticatedFetch('api/clases.php');
            if (!res) return;
            classes = await res.json();
            updateClassSelects();
            renderClassList();
        } catch (err) {
            console.error('Error loading classes', err);
        }
    }

    function updateClassSelects() {
        // Update Filter Dropdown
        const currentFilter = filterClass.value;
        filterClass.innerHTML = '<option value="">Todas las Clases</option>';
        classes.forEach(cls => {
            const option = document.createElement('option');
            option.value = cls.id;
            option.textContent = cls.nombre;
            filterClass.appendChild(option);
        });
        filterClass.value = currentFilter;

        // Update Form Dropdown
        studentClassSelect.innerHTML = '<option value="">Seleccionar Clase</option>';
        classes.forEach(cls => {
            const option = document.createElement('option');
            option.value = cls.id;
            option.textContent = cls.nombre;
            studentClassSelect.appendChild(option);
        });
    }

    function renderClassList() {
        classList.innerHTML = '';
        classes.forEach(cls => {
            const li = document.createElement('li');

            const spanName = document.createElement('span');
            spanName.textContent = cls.nombre;

            const divActions = document.createElement('div');
            divActions.className = 'class-actions';

            const btnEdit = document.createElement('button');
            btnEdit.className = 'btn-icon btn-edit';
            btnEdit.innerHTML = '<i class="fas fa-edit"></i>';
            btnEdit.onclick = () => editClass(cls.id, cls.nombre);

            const btnDelete = document.createElement('button');
            btnDelete.className = 'btn-icon btn-delete';
            btnDelete.innerHTML = '<i class="fas fa-trash"></i>';
            btnDelete.onclick = () => deleteClass(cls.id);

            divActions.appendChild(btnEdit);
            divActions.appendChild(btnDelete);

            li.appendChild(spanName);
            li.appendChild(divActions);

            classList.appendChild(li);
        });
    }

    async function editClass(id, currentName) {
        const newName = await showCustomConfirm('Editar Clase', 'Nuevo nombre para la clase:', { isPrompt: true, defaultValue: currentName });
        if (newName && newName.trim() !== '' && newName !== currentName) {
            try {
                const res = await authenticatedFetch('api/clases.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, nombre: newName.trim() })
                });
                if (!res) return;

                if (res.ok) {
                    loadClasses();
                } else {
                    const data = await res.json();
                    showCustomConfirm('Error', data.error, { isConfirm: false, type: 'danger' });
                }
            } catch (err) {
                console.error(err);
                showCustomConfirm('Error', 'Error al actualizar clase', { isConfirm: false, type: 'danger' });
            }
        }
    }

    async function deleteClass(id) {
        const confirmed = await showCustomConfirm('Eliminar Clase', '¿Seguro que quieres eliminar esta clase? Los alumnos en ella quedarán sin clase asignada.', { type: 'danger' });
        if (confirmed) {
            try {
                const res = await authenticatedFetch(`api/clases.php?id=${id}`, {
                    method: 'DELETE'
                });
                if (!res) return;

                if (res.ok) {
                    loadClasses();
                    loadStudents();
                } else {
                    const data = await res.json();
                    showCustomConfirm('Error', data.error, { isConfirm: false, type: 'danger' });
                }
            } catch (err) {
                console.error(err);
                showCustomConfirm('Error', 'Error al eliminar clase', { isConfirm: false, type: 'danger' });
            }
        }
    }

    async function loadStudents(page = currentPage) {
        currentPage = page;
        const search = searchInput.value;
        const classId = filterClass.value;
        const paymentStatus = filterPayment.value;
        const permissionStatus = filterPermission.value;

        let url = 'api/alumnos.php?';
        if (search) url += `search=${encodeURIComponent(search)}&`;
        if (classId) url += `clase_id=${encodeURIComponent(classId)}&`;
        if (paymentStatus !== '') url += `pago_status=${encodeURIComponent(paymentStatus)}&`;
        if (permissionStatus !== '') url += `publicar_redes=${encodeURIComponent(permissionStatus)}&`;

        // Paginación
        url += `page=${currentPage}&limit=${studentsPerPage}`;

        try {
            const res = await authenticatedFetch(url);
            if (!res) return;
            const result = await res.json();

            // Result is now { data, total, page, total_pages, ... }
            renderStudents(result.data);
            renderPagination(result);
        } catch (err) {
            console.error('Error loading students', err);
        }
    }

    function renderPagination(result) {
        const { total, page, total_pages } = result;
        paginationContainer.innerHTML = '';

        if (total_pages <= 1) return;

        // Info text
        const info = document.createElement('span');
        info.className = 'pagination-info';
        info.textContent = `Página ${page} de ${total_pages} (${total} alumnos)`;
        paginationContainer.appendChild(info);

        // Previous button
        const btnPrev = document.createElement('button');
        btnPrev.innerHTML = '<i class="fas fa-chevron-left"></i> Anterior';
        btnPrev.disabled = page <= 1;
        btnPrev.onclick = () => loadStudents(page - 1);
        paginationContainer.appendChild(btnPrev);

        // Page numbers (simplified: current, and maybe some neighbors if many)
        for (let i = 1; i <= total_pages; i++) {
            // Show only first, last, and around current page for better UX if many pages
            if (i === 1 || i === total_pages || (i >= page - 2 && i <= page + 2)) {
                const btnPage = document.createElement('button');
                btnPage.textContent = i;
                if (i === page) btnPage.className = 'active';
                btnPage.onclick = () => loadStudents(i);
                paginationContainer.appendChild(btnPage);
            } else if (i === page - 3 || i === page + 3) {
                const dots = document.createElement('span');
                dots.textContent = '...';
                paginationContainer.appendChild(dots);
            }
        }

        // Next button
        const btnNext = document.createElement('button');
        btnNext.innerHTML = 'Siguiente <i class="fas fa-chevron-right"></i>';
        btnNext.disabled = page >= total_pages;
        btnNext.onclick = () => loadStudents(page + 1);
        paginationContainer.appendChild(btnNext);
    }

    function renderStudents(students) {
        studentsGrid.innerHTML = '';

        if (students.length === 0) {
            studentsGrid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #636e72;">No se encontraron alumnos.</p>';
            return;
        }

        students.forEach(student => {
            const card = document.createElement('div');
            card.className = 'student-card';
            // Scale and pointer effect
            card.style.cursor = 'pointer';

            const photoUrl = student.foto ? student.foto : 'https://via.placeholder.com/80?text=Foto';
            const className = student.clase_nombre || 'Sin Clase';

            card.innerHTML = `
                <img src="${photoUrl}" alt="${student.nombre}" class="student-photo">
                <h3 class="student-name">${student.nombre} ${student.apellidos}</h3>
                <span class="student-class">${className}</span>
                <div class="student-info">
                    <p><i class="fas fa-envelope"></i> ${student.email}</p>
                    <p><i class="fas fa-phone"></i> ${student.telefono}</p>
                </div>
            `;

            // Add click event for profile
            card.addEventListener('click', () => {
                currentStudent = student;

                profilePhoto.src = photoUrl;
                profileClass.textContent = className;

                // --- Implement Dropdown View ---
                // We will hijack the profileName element to be our dropdown container

                // Defined values for the views
                const views = {
                    student: {
                        label: 'Alumno',
                        name: `${student.nombre} ${student.apellidos}`,
                        dni: student.dni,
                        email: student.email,
                        phone: student.telefono,
                        dob: student.fecha_nacimiento
                    },
                    mother: {
                        label: 'Madre',
                        name: `${student.nombre_madre || 'No reg.'} ${student.apellidos_madre || ''}`,
                        dni: student.dni_madre,
                        email: student.email_madre,
                        phone: student.telefono_madre,
                        dob: student.fecha_nacimiento_madre
                    },
                    father: {
                        label: 'Padre',
                        name: `${student.nombre_padre || 'No reg.'} ${student.apellidos_padre || ''}`,
                        dni: student.dni_padre,
                        email: student.email_padre,
                        phone: student.telefono_padre,
                        dob: student.fecha_nacimiento_padre
                    }
                };

                let currentView = 'student';

                function updateProfileDisplay(viewType) {
                    currentView = viewType;
                    const data = views[viewType];

                    // Update Dropdown/Title
                    const triggerHtml = `
                        <div class="profile-view-selector">
                            <div class="profile-name-trigger" id="profileViewTrigger">
                                <span>${data.name} <small style="color: #b2bec3; font-weight: normal;">(${data.label})</small></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="profile-view-menu" id="profileViewMenu">
                                <div class="profile-view-option" data-view="student"><i class="fas fa-user-graduate"></i> Alumno</div>
                                <div class="profile-view-option" data-view="mother"><i class="fas fa-female"></i> Madre</div>
                                <div class="profile-view-option" data-view="father"><i class="fas fa-male"></i> Padre</div>
                            </div>
                        </div>
                    `;
                    profileName.innerHTML = triggerHtml;

                    // Re-attach listeners because innerHTML wiped them
                    const trigger = document.getElementById('profileViewTrigger');
                    const menu = document.getElementById('profileViewMenu');
                    const options = document.querySelectorAll('.profile-view-option');

                    trigger.addEventListener('click', (e) => {
                        e.stopPropagation();
                        menu.classList.toggle('show');
                        trigger.classList.toggle('active');
                    });

                    // Outside click to close (local)
                    const closeMenu = (e) => {
                        if (!menu.contains(e.target) && !trigger.contains(e.target)) {
                            menu.classList.remove('show');
                            trigger.classList.remove('active');
                            document.removeEventListener('click', closeMenu);
                        }
                    };
                    setTimeout(() => document.addEventListener('click', closeMenu), 0);


                    options.forEach(opt => {
                        opt.addEventListener('click', (e) => {
                            e.stopPropagation();
                            updateProfileDisplay(opt.dataset.view);
                        });
                    });

                    // Update Details
                    profileDni.textContent = data.dni || 'No registrado';
                    profileEmail.textContent = data.email || 'No registrado';
                    profilePhone.textContent = data.phone || 'No registrado';

                    let dobFormatted = 'No registrado';
                    if (data.dob && data.dob !== '0000-00-00') {
                        const [y, m, d] = data.dob.split('-');
                        dobFormatted = `${d}/${m}/${y}`;
                    }
                    profileDob.textContent = dobFormatted;

                    // Hide/Show Permission based on view (only student has it?)
                    // The user said: "salvo por lo del permiso de imagenes y el estado de pago ya que eso solo va con el alumno"
                    // So we probably keep payment/permission visible but maybe only relevant to student?
                    // Or we just leave them there as constant "Student Status" blocks below the changing personal info.
                    // The request says "nombre del padre y madre y segun señales un nombre la informacion del alumno se cambia por la informacion del padre"
                    // So personal info changes. Permission/Payment stays constant (as they belong to the student account).
                    // I will leave Permission/Payment as is.
                }

                // Initialize view
                updateProfileDisplay('student');


                // Show Permission Status (Static)
                if (student.publicar_redes == 1) {
                    profilePermission.innerHTML = '<span class="badge-success"><i class="fas fa-check-circle"></i> Permiso Redes: SÍ</span>';
                } else {
                    profilePermission.innerHTML = '<span class="badge-danger"><i class="fas fa-times-circle"></i> Permiso Redes: NO</span>';
                }

                // Load Payment Summary for Profile (Static)
                loadPaymentSummary(student.id);

                openModal(profileModal);
            });

            studentsGrid.appendChild(card);
        });
    }
    function initYearSelect() {
        const currentYear = new Date().getFullYear();
        if (paymentYearSelect.options.length === 0) {
            for (let i = currentYear - 1; i <= currentYear + 1; i++) {
                const option = document.createElement('option');
                option.value = i;
                option.textContent = i;
                if (i === currentYear) option.selected = true;
                paymentYearSelect.appendChild(option);
            }
        }
    }

    async function loadPayments(studentId) {
        const year = paymentYearSelect.value;
        paymentMonthsGrid.innerHTML = '<p style="grid-column: 1/-1; text-align: center;">Cargando...</p>';

        try {
            const res = await authenticatedFetch(`api/pagos.php?alumno_id=${studentId}&anio=${year}`);
            if (!res) return;
            const payments = await res.json();
            renderPayments(studentId, year, payments);
        } catch (err) {
            console.error(err);
            paymentMonthsGrid.innerHTML = '<p>Error al cargar pagos</p>';
        }
    }

    function renderPayments(studentId, year, payments) {
        paymentMonthsGrid.innerHTML = '';
        const months = [
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
        ];

        months.forEach((monthName, index) => {
            const monthNum = index + 1;
            const isPaid = payments[monthNum] == 1; // Loose comparison for string/int '1'

            const div = document.createElement('div');
            div.className = `month-item ${isPaid ? 'paid' : ''}`;
            div.innerHTML = `
                ${monthName}
                <span class="status-icon"><i class="fas ${isPaid ? 'fa-check-circle' : 'fa-times-circle'}"></i></span>
            `;

            div.onclick = () => togglePayment(studentId, monthNum, year, isPaid);

            paymentMonthsGrid.appendChild(div);
        });
    }

    async function togglePayment(studentId, month, year, currentStatus) {
        const newStatus = !currentStatus;
        try {
            const res = await authenticatedFetch('api/pagos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    alumno_id: studentId,
                    mes: month,
                    anio: year,
                    pagado: newStatus
                })
            });
            if (!res) return;

            if (res.ok) {
                // Reload to reflect state (and animation/update)
                loadPayments(studentId);
            } else {
                showCustomConfirm('Error', 'Error al actualizar pago', { isConfirm: false, type: 'danger' });
            }
        } catch (err) {
            console.error(err);
            showCustomConfirm('Error', 'Error de conexión', { isConfirm: false, type: 'danger' });
        }
    }
    async function loadPaymentSummary(studentId) {
        const summaryBadge = document.getElementById('current-month-status');
        summaryBadge.className = 'status-badge'; // Reset
        summaryBadge.textContent = 'Cargando...';
        summaryBadge.style.background = '#b2bec3'; // Neutral gray loading

        const now = new Date();
        const year = now.getFullYear();
        const month = now.getMonth() + 1; // 1-12
        const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        const currentMonthName = monthNames[month - 1];

        try {
            const res = await authenticatedFetch(`api/pagos.php?alumno_id=${studentId}&anio=${year}`);
            if (!res) return;
            const payments = await res.json();

            const isPaid = payments[month] == 1;

            if (isPaid) {
                summaryBadge.textContent = `${currentMonthName}: PAGADO`;
                summaryBadge.classList.remove('pending');
                summaryBadge.classList.add('paid');
                summaryBadge.style.cursor = 'default';
                summaryBadge.title = '';
                summaryBadge.onclick = null;
            } else {
                summaryBadge.textContent = `${currentMonthName}: PENDIENTE`;
                summaryBadge.classList.remove('paid');
                summaryBadge.classList.add('pending');
                summaryBadge.style.cursor = 'pointer';
                summaryBadge.title = 'Haga clic para marcar como pagado';

                summaryBadge.onclick = async () => {
                    const confirmed = await showCustomConfirm(
                        'Confirmar Pago',
                        `¿Seguro que quieres marcar el mes de ${currentMonthName} como pagado para este alumno?`
                    );

                    if (confirmed) {
                        await togglePayment(studentId, month, year, false);
                        loadPaymentSummary(studentId); // Refresh the badge
                    }
                };
            }

        } catch (err) {
            console.error(err);
            summaryBadge.textContent = 'Error';
        }
    }
});
