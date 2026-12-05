/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Presentation / Client-Side Logic
 * Description: Pure Vanilla JavaScript live inline regex validation engine.
 *              Validates Saudi phone numbers, email syntax, card numbers, positive quantities,
 *              and required medical questionnaire fields.
 */

/*
 * Core Regex Patterns:
 * const REGEX_SAUDI_PHONE = /^(05)[0-9]{8}$/;           // Saudi Mobile e.g. 0501234567
 * const REGEX_EMAIL       = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
 * const REGEX_NATIONAL_ID = /^[12][0-9]{9}$/;          // Saudi National ID / Iqama (10 digits)
 * const REGEX_POSITIVE_INT= /^[1-9][0-9]*$/;
 *
 * Expected Exported Functions:
 *
 * 1. validateField(inputElement, regexPattern, errorMessage)
 *    - Attaches 'input' and 'blur' event listeners to form fields.
 *    - Renders dynamic .form-feedback messages in green (valid) or red (invalid).
 *
 * 2. initAppointmentFormValidation(formSelector)
 *    - Validates Patient Name, Saudi Phone, Branch, Service, and Date.
 *
 * 3. initStoreCheckoutValidation(formSelector)
 *    - Validates Delivery branch vs address, Mada card number simulation, phone.
 *
 * 4. initAdminProductValidation(formSelector)
 *    - Validates Price (> 0), Stock (>= 0), SKU non-empty, and File image extension.
 */
