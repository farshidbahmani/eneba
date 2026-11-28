import type { ReactNode } from 'react';
import './home-layout.css';

interface HomeContentContainerProps {
  children: ReactNode;
  className?: string;
}

/** Centers homepage sections within the shared max content width (banner excluded). */
export function HomeContentContainer({ children, className }: HomeContentContainerProps) {
  const classes = ['home-content-container', className].filter(Boolean).join(' ');
  return <div className={classes}>{children}</div>;
}