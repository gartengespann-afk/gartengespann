import { createFileRoute } from "@tanstack/react-router";
import { useRef, useState, type ChangeEvent, type FormEvent } from "react";

import { Footer } from "@/components/site/Footer";
import { Header } from "@/components/site/Header";
import { PageHeader } from "@/components/site/PageHeader";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { apiRequest } from "@/lib/api";
import { useAuth } from "@/lib/auth";

export const Route = createFileRoute("/widerruf")({
  head: () => ({
    meta: [
      { title: "Vertrag widerrufen – GARTEN-GESPANN" },
      {
        name: "description",
        content:
          "Widerrufen Sie Ihren Vertrag zu einer Bestellung bei GARTEN-GESPANN. Auch ohne Kundenkonto möglich.",
      },
    ],
  }),
  component: WithdrawalPage,
});

type WithdrawalForm = {
  name: string;
  orderNumber: string;
  email: string;
  articles: string;
};

const INITIAL_FORM: WithdrawalForm = {
  name: "",
  orderNumber: "",
  email: "",
  articles: "",
};

function WithdrawalPage() {
  const { csrfToken, loading: authLoading, error: authError } = useAuth();
  const [form, setForm] = useState<WithdrawalForm>(INITIAL_FORM);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [submitSuccess, setSubmitSuccess] = useState(false);
  const submittingRef = useRef(false);

  const handleChange = (event: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = event.target;
    setForm((current) => ({ ...current, [name]: value }));
    setSubmitSuccess(false);
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (submittingRef.current) return;

    setSubmitError(null);
    setSubmitSuccess(false);

    if (!csrfToken) {
      setSubmitError(
        authError ??
          "Die sichere Sitzung konnte nicht geöffnet werden. Bitte laden Sie die Seite neu.",
      );
      return;
    }

    submittingRef.current = true;
    setIsSubmitting(true);

    try {
      await apiRequest<{ message: string }>("/api/widerruf.php", {
        method: "POST",
        headers: { "X-CSRF-Token": csrfToken },
        body: JSON.stringify({
          name: form.name.trim(),
          order_number: form.orderNumber.trim(),
          email: form.email.trim(),
          articles: form.articles.trim(),
        }),
      });
      setForm(INITIAL_FORM);
      setSubmitSuccess(true);
    } catch (cause: unknown) {
      setSubmitError(
        cause instanceof Error
          ? cause.message
          : "Ihre Widerrufserklärung konnte nicht gesendet werden.",
      );
    } finally {
      submittingRef.current = false;
      setIsSubmitting(false);
    }
  };

  const submitDisabled = isSubmitting || authLoading || !csrfToken;

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Header />
      <PageHeader title="Vertrag widerrufen" />

      <main className="container mx-auto flex-1 px-4 py-8 md:py-12">
        <div className="mx-auto max-w-2xl rounded-2xl border bg-card p-5 shadow-sm sm:p-8">
          <p className="text-sm leading-relaxed text-muted-foreground md:text-base">
            Bitte geben Sie Ihre Daten und die Bestellnummer an. Sie können auch eine teilweise
            Rücksendung anfordern, indem Sie die betreffenden Artikel unten nennen.
          </p>

          <form onSubmit={handleSubmit} className="mt-6 space-y-5">
            <div aria-live="polite">
              {submitSuccess && (
                <p
                  role="status"
                  className="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-900"
                >
                  Ihre Widerrufserklärung wurde erfolgreich übermittelt. Eine Bestätigung wurde an
                  Ihre E-Mail-Adresse gesendet.
                </p>
              )}
              {submitError && (
                <p
                  role="alert"
                  className="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                >
                  {submitError}
                </p>
              )}
            </div>

            <div className="space-y-2">
              <Label htmlFor="withdrawal-name" className="text-sm md:text-base">
                Name
              </Label>
              <Input
                id="withdrawal-name"
                name="name"
                value={form.name}
                onChange={handleChange}
                autoComplete="name"
                required
                maxLength={150}
              />
            </div>

            <div className="space-y-2">
              <Label htmlFor="withdrawal-order" className="text-sm md:text-base">
                Bestellnummer
              </Label>
              <Input
                id="withdrawal-order"
                name="orderNumber"
                value={form.orderNumber}
                onChange={handleChange}
                inputMode="numeric"
                autoComplete="off"
                required
                maxLength={20}
              />
            </div>

            <div className="space-y-2">
              <Label htmlFor="withdrawal-email" className="text-sm md:text-base">
                E-Mail für die Bestätigung
              </Label>
              <Input
                id="withdrawal-email"
                name="email"
                type="email"
                value={form.email}
                onChange={handleChange}
                autoComplete="email"
                required
                maxLength={254}
              />
            </div>

            <div className="space-y-2">
              <Label htmlFor="withdrawal-articles" className="text-sm md:text-base">
                Betroffene Artikel (optional)
              </Label>
              <Textarea
                id="withdrawal-articles"
                name="articles"
                value={form.articles}
                onChange={handleChange}
                rows={5}
                maxLength={4000}
                placeholder="Bei teilweisem Widerruf: Artikel oder Produktnamen angeben"
              />
              <p className="text-xs text-muted-foreground">
                Leer lassen, wenn Sie die gesamte Bestellung widerrufen möchten.
              </p>
            </div>

            <Button
              type="submit"
              disabled={submitDisabled}
              size="lg"
              className="w-full bg-accent text-accent-foreground hover:bg-accent/90 sm:w-auto"
            >
              {isSubmitting ? "Wird gesendet…" : "Widerruf bestätigen"}
            </Button>
          </form>
        </div>
      </main>

      <Footer />
    </div>
  );
}
