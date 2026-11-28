export function HeaderLocale() {
  return (
    <button type="button" className="header-locale" aria-label="Language and currency">
      <span className="header-locale__flag" aria-hidden="true">
        <LithuaniaFlag />
      </span>
      <span className="header-locale__text">English EU | EUR</span>
    </button>
  );
}

function LithuaniaFlag() {
  return (
    <svg width="20" height="14" viewBox="0 0 20 14" aria-hidden="true">
      <rect width="20" height="14" fill="#FDB913" />
      <rect y="4.67" width="20" height="4.66" fill="#006A44" />
      <rect y="9.33" width="20" height="4.67" fill="#C1272D" />
    </svg>
  );
}