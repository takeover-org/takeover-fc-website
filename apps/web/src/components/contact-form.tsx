"use client";

import { useState, type FormEvent } from "react";
import type { Contact } from "@/lib/data";

const ENQUIRY_TYPES = [
  "General",
  "Partnership",
  "Sponsorship",
  "Media",
  "Player",
  "Coaching",
  "Volunteer",
  "Support",
  "Careers",
] as const;

/** The backend that stores the enquiry and emails it (Resend). */
const ENQUIRY_ENDPOINT = `${(process.env.NEXT_PUBLIC_API_URL ?? "").replace(/\/$/, "")}/enquiries`;

type Status = "idle" | "sending" | "sent" | "error";

const fieldClass =
  "w-full rounded-lg border border-cream/15 bg-cream/[0.04] px-4 py-3 text-sm text-cream placeholder:text-cream/30 focus:border-gold-400/60 focus:outline-none";

const labelClass =
  "block text-[0.6875rem] font-bold uppercase tracking-[0.14em] text-cream/50";

/**
 * Contact form (§45).
 *
 * There is no server or CMS behind the site yet, so rather than pretend to
 * submit, the form composes a fully-populated email in the visitor's mail client
 * and says so plainly. Swap `handleSubmit` for a POST to a form endpoint when a
 * backend exists — the markup and validation do not need to change.
 */
export function ContactForm({
  contact,
  defaultEnquiry = "General",
  compact = false,
}: {
  /** The club's addresses, from Site settings. */
  contact: Contact;
  defaultEnquiry?: string;
  compact?: boolean;
}) {
  const [enquiry, setEnquiry] = useState(defaultEnquiry);
  const [status, setStatus] = useState<Status>("idle");
  const [error, setError] = useState<string | null>(null);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    setStatus("sending");
    setError(null);

    try {
      const res = await fetch(ENQUIRY_ENDPOINT, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({
          type: String(data.get("enquiryType") ?? "General"),
          name: String(data.get("name") ?? ""),
          email: String(data.get("email") ?? ""),
          phone: String(data.get("phone") ?? ""),
          organisation: String(data.get("organisation") ?? ""),
          message: String(data.get("message") ?? ""),
          consent: data.get("consent") === "on",
          website: String(data.get("website") ?? ""),
          page: window.location.pathname,
        }),
      });

      if (res.status === 429) {
        throw new Error("Too many messages from this connection. Please wait ten minutes and try again.");
      }
      if (res.status === 422) {
        const body = await res.json().catch(() => null);
        const first = body?.errors ? Object.values(body.errors as Record<string, string[]>)[0]?.[0] : null;
        throw new Error(first ?? "Please check the form and try again.");
      }
      if (!res.ok) throw new Error("The message could not be sent.");

      form.reset();
      setEnquiry(defaultEnquiry);
      setStatus("sent");
    } catch (err) {
      // Typed text stays in the fields so nothing is lost.
      setError(err instanceof Error ? err.message : "The message could not be sent.");
      setStatus("error");
    }
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <div className={compact ? "space-y-5" : "grid gap-5 sm:grid-cols-2"}>
        <div>
          <label htmlFor="cf-name" className={labelClass}>
            Name <span className="text-gold-400">*</span>
          </label>
          <input
            id="cf-name"
            name="name"
            type="text"
            required
            autoComplete="name"
            className={`${fieldClass} mt-2`}
          />
        </div>

        <div>
          <label htmlFor="cf-email" className={labelClass}>
            Email <span className="text-gold-400">*</span>
          </label>
          <input
            id="cf-email"
            name="email"
            type="email"
            required
            autoComplete="email"
            className={`${fieldClass} mt-2`}
          />
        </div>

        <div>
          <label htmlFor="cf-phone" className={labelClass}>
            Phone
          </label>
          <input
            id="cf-phone"
            name="phone"
            type="tel"
            autoComplete="tel"
            className={`${fieldClass} mt-2`}
          />
        </div>

        <div>
          <label htmlFor="cf-org" className={labelClass}>
            Organisation
          </label>
          <input
            id="cf-org"
            name="organisation"
            type="text"
            autoComplete="organization"
            className={`${fieldClass} mt-2`}
          />
        </div>
      </div>

      <div>
        <label htmlFor="cf-type" className={labelClass}>
          Enquiry type <span className="text-gold-400">*</span>
        </label>
        <select
          id="cf-type"
          name="enquiryType"
          required
          value={enquiry}
          onChange={(event) => setEnquiry(event.target.value)}
          className={`${fieldClass} mt-2 appearance-none`}
        >
          {ENQUIRY_TYPES.map((type) => (
            <option key={type} value={type} className="bg-pitch-900">
              {type}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label htmlFor="cf-message" className={labelClass}>
          Message <span className="text-gold-400">*</span>
        </label>
        <textarea
          id="cf-message"
          name="message"
          required
          rows={6}
          className={`${fieldClass} mt-2 resize-y`}
        />
      </div>

      {/* Hidden from people; bots fill it in and are ignored. */}
      <div aria-hidden="true" className="hidden">
        <label htmlFor="cf-website">Leave this empty</label>
        <input id="cf-website" name="website" type="text" tabIndex={-1} autoComplete="off" />
      </div>

      <label className="flex items-start gap-3 text-sm leading-relaxed text-cream/70">
        <input
          name="consent"
          type="checkbox"
          required
          className="mt-1 h-5 w-5 shrink-0 accent-emerald-500"
        />
        <span>
          I agree that Takeover Creatives FC may use these details to reply to my message, as
          described in the{" "}
          <a href="/privacy" className="text-gold-400 underline underline-offset-4">
            privacy policy
          </a>
          .
        </span>
      </label>

      <div className="flex flex-wrap items-center gap-4 pt-2">
        <button
          type="submit"
          disabled={status === "sending"}
          className="rounded-full bg-emerald-500 px-7 py-3.5 text-[0.8125rem] font-bold uppercase tracking-[0.14em] text-white transition-colors hover:bg-emerald-400 hover:text-pitch-950 disabled:opacity-60"
        >
          {status === "sending" ? "Sending…" : "Send enquiry"}
        </button>
        <p aria-live="polite" className="text-sm text-cream/60">
          {status === "sent"
            ? "Thank you. Your message has reached the club, and a confirmation is on its way to your inbox."
            : `We usually reply within two working days. You can also email ${contact.general}.`}
        </p>
      </div>

      {status === "error" && error ? (
        <p role="alert" className="rounded-xl border border-gold-400/30 bg-gold-400/[0.07] px-5 py-4 text-sm text-gold-200">
          Nothing was sent: {error} If it keeps failing, email {contact.general}.
        </p>
      ) : null}
    </form>
  );
}
