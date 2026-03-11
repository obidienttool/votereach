/**
 * VoteReach NG
 * File: assets/js/form.js
 * Purpose: Wizard navigation, cascading dropdowns, and client-side validation
 * Last Updated: 2026-03-09
 */

document.addEventListener('DOMContentLoaded', function() {
    const stateSelect = document.getElementById('state');
    const lgaSelect = document.getElementById('lga');
    const samePhoneCheck = document.getElementById('samePhone');
    const phoneCall = document.getElementById('phone_call');
    const phoneWhatsapp = document.getElementById('phone_whatsapp');

    // Cascading States -> LGAs
    if (stateSelect && lgaSelect) {
        stateSelect.addEventListener('change', function() {
            const stateId = this.value;
            const lgas = lgaData[stateId] || [];
            
            lgaSelect.innerHTML = '<option value="">Select LGA</option>';
            if (lgas.length > 0) {
                lgaSelect.disabled = false;
                lgaSelect.classList.remove('bg-gray-50');
                lgas.sort().forEach(lga => {
                    const option = document.createElement('option');
                    option.value = lga;
                    option.textContent = lga;
                    lgaSelect.appendChild(option);
                });
            } else {
                lgaSelect.disabled = true;
                lgaSelect.classList.add('bg-gray-50');
            }
        });
    }

    // Sync WhatsApp Phone
    if (samePhoneCheck && phoneCall && phoneWhatsapp) {
        samePhoneCheck.addEventListener('change', function() {
            if (this.checked) {
                phoneWhatsapp.value = phoneCall.value;
                phoneWhatsapp.readOnly = true;
                phoneWhatsapp.classList.add('bg-gray-50');
            } else {
                phoneWhatsapp.readOnly = false;
                phoneWhatsapp.classList.remove('bg-gray-50');
            }
        });

        phoneCall.addEventListener('input', function() {
            if (samePhoneCheck.checked) {
                phoneWhatsapp.value = this.value;
            }
        });
    }
});

/**
 * Switch between wizard steps
 */
function nextStep(step) {
    // Basic validation before allowing next step
    if (step > 1) {
        const prevStep = document.getElementById('step-' + (step - 1));
        const inputs = prevStep.querySelectorAll('input[required], select[required]');
        let valid = true;

        inputs.forEach(input => {
            if (!input.value) {
                input.classList.add('border-red-500');
                valid = false;
            } else {
                input.classList.remove('border-red-500');
            }
        });

        // Age validation in step 1
        if (step === 2) {
            const dob = prevStep.querySelector('input[name="date_of_birth"]').value;
            if (dob) {
                const age = calculateAge(dob);
                if (age < 18) {
                    alert('You must be 18 years or older to register.');
                    valid = false;
                }
            }
        }

        if (!valid) return;
    }

    // Hide all steps
    document.querySelectorAll('.step').forEach(s => s.classList.remove('step-active'));
    
    // Show target step
    document.getElementById('step-' + step).classList.add('step-active');

    // Update progress bar
    const progress = (step / 3) * 100;
    document.getElementById('progress-bar').style.width = progress + '%';

    // Update labels
    for (let i = 1; i <= 3; i++) {
        const label = document.getElementById('step-label-' + i);
        if (i <= step) {
            label.classList.add('text-green-600');
        } else {
            label.classList.remove('text-green-600');
        }
    }

    // Scroll to top of form
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * Client-side age calculation
 */
function calculateAge(dobString) {
    const today = new Date();
    const birthDate = new Date(dobString);
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}
