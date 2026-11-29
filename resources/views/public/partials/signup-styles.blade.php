.signup-form .field {
    margin-bottom: 16px;
    flex: 1;
}

.signup-form .field-row {
    display: flex;
    gap: 16px;
}

@media (max-width: 640px) {
    .signup-form .field-row {
        flex-direction: column;
        gap: 0;
    }
}

.signup-form label {
    display: block;
    font-size: .9rem;
    font-weight: 500;
    margin-bottom: 6px;
}

.signup-form input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #E4D8D1;
    border-radius: 12px;
    background: #fff;
    font: inherit;
    outline: none;
}

.signup-form input:focus {
    border-color: var(--brand-magenta);
}

.signup-form .field-error {
    display: block;
    margin-top: 4px;
    font-size: .85rem;
    color: #9B1C1C;
}

.signup-form .hp-field {
    position: absolute;
    left: -10000px;
    width: 1px;
    height: 1px;
    overflow: hidden;
}
