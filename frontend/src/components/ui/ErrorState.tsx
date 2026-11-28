import './state.css';

interface ErrorStateProps {
  message: string;
  onRetry?: () => void;
}

export function ErrorState({ message, onRetry }: ErrorStateProps) {
  return (
    <div className="state state--error" role="alert">
      <p className="state__message">{message}</p>
      {onRetry ? (
        <button type="button" className="state__button" onClick={onRetry}>
          Try again
        </button>
      ) : null}
    </div>
  );
}