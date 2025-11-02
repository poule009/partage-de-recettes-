// Script pour la gestion des onglets et formulaires

document.addEventListener('DOMContentLoaded', function() {
    // Onglets d'authentification
    const loginTab = document.getElementById('login-tab');
    const registerTab = document.getElementById('register-tab');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    if (loginTab && registerTab) {
        loginTab.addEventListener('click', function() {
            loginTab.classList.add('active');
            registerTab.classList.remove('active');
            loginForm.style.display = 'block';
            registerForm.style.display = 'none';
        });

        registerTab.addEventListener('click', function() {
            registerTab.classList.add('active');
            loginTab.classList.remove('active');
            registerForm.style.display = 'block';
            loginForm.style.display = 'none';
        });
    }

    // Formulaire d'ajout de recette
    const addRecipeBtn = document.getElementById('add-recipe-btn');
    const addRecipeForm = document.getElementById('add-recipe-form');
    const cancelAddBtn = document.getElementById('cancel-add');

    if (addRecipeBtn && addRecipeForm) {
        addRecipeBtn.addEventListener('click', function() {
            addRecipeForm.style.display = 'block';
            addRecipeBtn.style.display = 'none';
        });

        if (cancelAddBtn) {
            cancelAddBtn.addEventListener('click', function() {
                addRecipeForm.style.display = 'none';
                addRecipeBtn.style.display = 'inline-block';
            });
        }
    }

    // Formulaire de modification de recette
    const editButtons = document.querySelectorAll('.edit-recipe-btn');
    const editForm = document.getElementById('edit-recipe-form');
    const cancelEditBtn = document.getElementById('cancel-edit');

    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const recipeId = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            const ingredients = this.getAttribute('data-ingredients');
            const instructions = this.getAttribute('data-instructions');

            document.getElementById('edit-recipe-id').value = recipeId;
            document.getElementById('edit-title').value = title;
            document.getElementById('edit-ingredients').value = ingredients;
            document.getElementById('edit-instructions').value = instructions;

            editForm.style.display = 'block';
            addRecipeForm.style.display = 'none';
            addRecipeBtn.style.display = 'none';
        });
    });

    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', function() {
            editForm.style.display = 'none';
            addRecipeBtn.style.display = 'inline-block';
        });
    }

    // Onglets d'administration
    const pendingTab = document.getElementById('pending-tab');
    const allRecipesTab = document.getElementById('all-recipes-tab');
    const contactsTab = document.getElementById('contacts-tab');
    const pendingSection = document.getElementById('pending-recipes');
    const allRecipesSection = document.getElementById('all-recipes');
    const contactsSection = document.getElementById('contacts');

    if (pendingTab && allRecipesTab && contactsTab) {
        pendingTab.addEventListener('click', function() {
            pendingTab.classList.add('active');
            allRecipesTab.classList.remove('active');
            contactsTab.classList.remove('active');
            pendingSection.style.display = 'block';
            allRecipesSection.style.display = 'none';
            contactsSection.style.display = 'none';
        });

        allRecipesTab.addEventListener('click', function() {
            allRecipesTab.classList.add('active');
            pendingTab.classList.remove('active');
            contactsTab.classList.remove('active');
            allRecipesSection.style.display = 'block';
            pendingSection.style.display = 'none';
            contactsSection.style.display = 'none';
        });

        contactsTab.addEventListener('click', function() {
            contactsTab.classList.add('active');
            pendingTab.classList.remove('active');
            allRecipesTab.classList.remove('active');
            contactsSection.style.display = 'block';
            pendingSection.style.display = 'none';
            allRecipesSection.style.display = 'none';
        });
    }
});
