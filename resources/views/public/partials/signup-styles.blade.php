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

.plan-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 20px;
}

.plan-actions .btn {
    text-align: center;
}

.signup-form select {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #E4D8D1;
    border-radius: 12px;
    background: #fff;
    font: inherit;
}

.signup-form .plan-summary {
    margin-bottom: 18px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #FBF7F9;
    border: 1px solid var(--brand-line);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.signup-form .plan-change {
    color: var(--brand-magenta);
    font-size: .9rem;
    white-space: nowrap;
    text-decoration: none;
    border-bottom: 1px solid currentColor;
}

.signup-form .field-help {
    display: block;
    margin-top: 4px;
    font-size: .85rem;
    color: var(--brand-muted);
}
