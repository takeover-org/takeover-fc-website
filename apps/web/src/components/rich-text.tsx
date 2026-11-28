import { cn } from "@/lib/utils";

/**
 * Text written in the admin panel's rich editor.
 *
 * The HTML is sanitised by the backend before it is served (Filament's
 * renderer plus Symfony's HtmlSanitizer), so it is safe to set directly. The
 * look of every element lives in the .rich-text rules in globals.css.
 */
export function RichText({ html, className }: { html: string | null | undefined; className?: string }) {
  if (!html) return null;
  return <div className={cn("rich-text", className)} dangerouslySetInnerHTML={{ __html: html }} />;
}
