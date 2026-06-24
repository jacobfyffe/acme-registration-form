'use strict';

/* 1. Satisfaction range slider */

function updateSatDisplay() {
  var slider = document.getElementById('satisfaction');
  var display = document.getElementById('satVal');
  if (slider && display) {
    display.textContent = slider.value;
  }
}

// Wire up the slider on page load and on every change
var slider = document.getElementById('satisfaction');
if (slider) {
  slider.addEventListener('input', updateSatDisplay);
  updateSatDisplay();
}


/* 2. Client-side validation */

/**
 * validateForm
 * Runs client-side checks on required fields, email format, radio
 * selections, and the annual income range. Displays an error banner
 * and blocks submission if any check fails.
 *
 * @param {HTMLFormElement} form
 * @returns {boolean}
 */
function validateForm(form) {
  var errors = [];
  function val(name) {
    var el = form.elements[name];
    return el ? el.value.trim() : '';
  }

  function radioVal(name) {
    var radios = form.elements[name];
    if (!radios) return '';
    var list = radios.length !== undefined ? radios : [radios];
    for (var i = 0; i < list.length; i++) {
      if (list[i].checked) return list[i].value;
    }
    return '';
  }

  // Required text fields
  if (!val('first_name'))  errors.push('First name is required.');
  if (!val('last_name'))   errors.push('Last name is required.');
  if (!val('dob'))         errors.push('Date of birth is required.');
  if (!val('email'))       errors.push('Email address is required.');
  if (!val('address'))     errors.push('Street address is required.');
  if (!val('city'))        errors.push('City is required.');

  // Email format
  var emailVal = val('email');
  if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
    errors.push('Email address format is not valid.');
  }

  // Required radio buttons
  if (!radioVal('gender'))       errors.push('Please select a gender.');
  if (!radioVal('contact_pref')) errors.push('Please select a preferred contact method.');

  // Annual income
  var incomeStr = val('annual_income');
  if (incomeStr !== '') {
    var income = parseInt(incomeStr, 10);
    if (isNaN(income) || income < 0 || income > 9999999) {
      errors.push('Annual income must be a whole number between 0 and 9,999,999.');
    }
  }

  // Show errors or allow submission
  if (errors.length > 0) {
    showErrorBanner(errors);
    return false;   
  }

  removeErrorBanner();
  return true;      
}


/* 3. Error banner helpers */

/**
 * showErrorBanner
 * Inserts/replaces a styled error list above the form card
 *
 * @param {string[]} messages
 */
function showErrorBanner(messages) {
  removeErrorBanner();

  var banner = document.createElement('div');
  banner.id = 'errorBanner';
  banner.setAttribute('role', 'alert');
  banner.style.cssText = [
    'max-width:760px',
    'margin:0 auto 24px',
    'background:#2a1010',
    'border:1px solid #e85540',
    'border-radius:8px',
    'padding:16px 20px',
    'color:#f5b8b0',
    'font-family:var(--font-body,sans-serif)',
    'font-size:.9rem',
    'line-height:1.7',
  ].join(';');

  var heading = document.createElement('strong');
  heading.textContent = 'Please correct the following:';
  banner.appendChild(heading);

  var ul = document.createElement('ul');
  ul.style.cssText = 'margin:8px 0 0 18px;';
  messages.forEach(function (msg) {
    var li = document.createElement('li');
    li.textContent = msg;
    ul.appendChild(li);
  });
  banner.appendChild(ul);

  var card = document.querySelector('.card');
  if (card) {
    card.parentNode.insertBefore(banner, card);
    banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
}

function removeErrorBanner() {
  var existing = document.getElementById('errorBanner');
  if (existing) existing.parentNode.removeChild(existing);
}

var form = document.querySelector('form.card');
if (form) {
  form.addEventListener('submit', function (event) {
    if (!validateForm(form)) {
      event.preventDefault();
    }
  });
}