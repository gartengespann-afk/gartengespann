import { Link, createFileRoute } from "@tanstack/react-router";
import { CheckCircle2, Clock3, Mail } from "lucide-react";
import { Header } from "@/components/site/Header";
import { Footer } from "@/components/site/Footer";
import { Button } from "@/components/ui/button";
import { useLang } from "@/lib/i18n";

export const Route = createFileRoute("/order-confirmation")({
  validateSearch: (search: Record<string, unknown>) => ({
    order:
      typeof search.order === "string"
        ? search.order
        : typeof search.order === "number"
          ? String(search.order)
          : "",
  }),
  head: () => ({
    meta: [
      { title: "Commande enregistrée – GARTEN-GESPANN" },
      {
        name: "description",
        content:
          "Votre commande est enregistrée. Consultez votre e-mail pour effectuer le virement et finaliser la commande.",
      },
    ],
  }),
  component: OrderConfirmationPage,
});

function OrderConfirmationPage() {
  const { order } = Route.useSearch();
  const { t } = useLang();

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Header />
      <main className="container mx-auto flex-1 px-4 py-10 md:py-14">
        <div className="mx-auto max-w-3xl rounded-3xl border bg-card p-6 shadow-sm sm:p-8 md:p-10">
          <div className="flex flex-col items-center text-center">
            <CheckCircle2 className="h-14 w-14 text-green-600" />
            <h1 className="mt-4 font-serif text-3xl font-semibold text-foreground md:text-4xl">
              {t("orderThankYouTitle")}
            </h1>
            <p className="mt-3 text-base text-muted-foreground">{t("orderThankYouIntro")}</p>
            {order && (
              <p className="mt-3 text-sm font-medium text-foreground">
                {t("orderNumber")} #{order}
              </p>
            )}
          </div>

          <section className="mt-8 rounded-2xl border border-primary/20 bg-primary/5 p-5 md:p-6">
            <div className="flex items-start gap-3">
              <Mail className="mt-0.5 h-6 w-6 shrink-0 text-primary" />
              <div>
                <h2 className="font-semibold text-foreground">{t("orderThankYouEmailTitle")}</h2>
                <p className="mt-2 text-sm leading-relaxed text-muted-foreground md:text-base">
                  {t("orderThankYouEmailText")}
                </p>
              </div>
            </div>
          </section>

          <section className="mt-6">
            <h2 className="font-semibold text-foreground">{t("orderThankYouStepsTitle")}</h2>
            <ol className="mt-4 space-y-3">
              {[t("orderThankYouStep1"), t("orderThankYouStep2"), t("orderThankYouStep3")].map(
                (step, index) => (
                  <li key={step} className="flex gap-3 text-sm text-muted-foreground md:text-base">
                    <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-accent-foreground">
                      {index + 1}
                    </span>
                    <span className="pt-0.5 leading-relaxed">{step}</span>
                  </li>
                ),
              )}
            </ol>
          </section>

          <div className="mt-6 flex items-start gap-3 rounded-xl border bg-muted/30 p-4">
            <Clock3 className="mt-0.5 h-5 w-5 shrink-0 text-primary" />
            <p className="text-sm leading-relaxed text-muted-foreground">
              {t("orderThankYouReserve")}
            </p>
          </div>

          <p className="mt-6 text-sm leading-relaxed text-muted-foreground">
            {t("orderThankYouSpam")}
          </p>
          <p className="mt-4 font-medium text-foreground">{t("orderThankYouClosing")}</p>

          <div className="mt-8 flex justify-center">
            <Button asChild>
              <Link to="/shop">{t("orderThankYouBackShop")}</Link>
            </Button>
          </div>
        </div>
      </main>
      <Footer />
    </div>
  );
}
