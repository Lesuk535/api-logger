import { Button } from "@/components/ui/button";

export interface ErrorScreenProps {
  title: string;
  message: string;
  actionLabel: string;
  onAction: () => void;
}

export function ErrorScreen({
  title,
  message,
  actionLabel,
  onAction,
}: ErrorScreenProps) {
  return (
    <div className="flex min-h-screen items-center justify-center bg-white p-6 dark:bg-gray-900">
      <div role="alert" className="w-full max-w-md text-center">
        <h1 className="mb-2 text-title-sm font-semibold text-gray-800 dark:text-white/90">
          {title}
        </h1>
        <p className="mb-6 text-sm text-gray-500 dark:text-gray-400">
          {message}
        </p>
        <Button onClick={onAction}>{actionLabel}</Button>
      </div>
    </div>
  );
}
