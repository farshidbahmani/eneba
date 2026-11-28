import type { ReactNode } from 'react';
import './state.css';

interface EmptyStateProps {
  message?: string;
  title?: string;
  description?: string;
  action?: ReactNode;
}

export function EmptyState({ message, title, description, action }: EmptyStateProps) {
  return (
    <div className="state state--empty" role="status">
      {title ? <h2 className="state__title">{title}</h2> : null}
      {description ? <p className="state__message">{description}</p> : null}
      {message ? <p className="state__message">{message}</p> : null}
      {action ? <div className="state__action">{action}</div> : null}
    </div>
  );
}